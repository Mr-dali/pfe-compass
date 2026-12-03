<?php

namespace App\Tests\Service;

use App\Entity\AcademicPeriod;
use App\Entity\Application;
use App\Entity\Company;
use App\Entity\Internship;
use App\Entity\Offer;
use App\Entity\Student;
use App\Enum\ApplicationStatus;
use App\Enum\InternshipStatus;
use App\Enum\OfferStatus;
use App\Repository\AcademicPeriodRepository;
use App\Repository\InternshipRepository;
use App\Service\ApplicationWorkflow;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use PHPUnit\Framework\TestCase;

class ApplicationWorkflowTest extends TestCase
{
    public function testAcceptCreatesInternshipForCurrentPeriod(): void
    {
        $student = new Student();
        $offer = (new Offer())
            ->setTitle('Sujet')
            ->setDescription('Description')
            ->setCompany(new Company())
            ->setStatus(OfferStatus::PUBLISHED);
        $application = (new Application())
            ->setStudent($student)
            ->setOffer($offer)
            ->setMotivation('Ma motivation');
        $period = (new AcademicPeriod())
            ->setName('2026-2027')
            ->setStartsAt(new \DateTimeImmutable('2026-09-01'))
            ->setEndsAt(new \DateTimeImmutable('2027-08-31'))
            ->setIsCurrent(true);

        $periods = $this->createMock(AcademicPeriodRepository::class);
        $periods->expects(self::once())->method('findCurrent')->willReturn($period);

        $internships = $this->createMock(InternshipRepository::class);
        $internships->expects(self::once())->method('hasActiveForStudent')->with($student)->willReturn(false);
        $internships->expects(self::once())->method('findForStudentAndPeriod')->with($student, $period)->willReturn(null);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::callback(
            static fn (Internship $internship): bool =>
                $internship->getStudent() === $student
                && $internship->getOffer() === $offer
                && $internship->getAcademicPeriod() === $period
                && $internship->getApplication() === $application
                && $internship->getStatus() === InternshipStatus::AWAITING_AGREEMENT
        ));
        $entityManager->expects(self::once())->method('flush');

        $internship = (new ApplicationWorkflow($entityManager, $periods, $internships))->accept($application);

        self::assertSame(ApplicationStatus::ACCEPTED, $application->getStatus());
        self::assertSame(InternshipStatus::AWAITING_AGREEMENT, $internship->getStatus());
    }

    public function testAcceptRequiresCurrentPeriod(): void
    {
        $application = (new Application())
            ->setStudent(new Student())
            ->setOffer((new Offer())->setTitle('Sujet')->setDescription('Description')->setCompany(new Company()));
        $periods = $this->createMock(AcademicPeriodRepository::class);
        $periods->method('findCurrent')->willReturn(null);
        $internships = $this->createMock(InternshipRepository::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $this->expectException(DomainException::class);
        (new ApplicationWorkflow($entityManager, $periods, $internships))->accept($application);
    }

    public function testAcceptRejectsStudentAlreadyAssignedWithinPeriod(): void
    {
        $student = new Student();
        $period = (new AcademicPeriod())
            ->setName('2026-2027')
            ->setStartsAt(new \DateTimeImmutable('2026-09-01'))
            ->setEndsAt(new \DateTimeImmutable('2027-08-31'));
        $application = (new Application())
            ->setStudent($student)
            ->setOffer((new Offer())->setTitle('Sujet')->setDescription('Description')->setCompany(new Company()));
        $periods = $this->createMock(AcademicPeriodRepository::class);
        $periods->method('findCurrent')->willReturn($period);
        $internships = $this->createMock(InternshipRepository::class);
        $internships->method('hasActiveForStudent')->willReturn(false);
        $internships->method('findForStudentAndPeriod')->willReturn(new Internship());
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');

        $this->expectException(DomainException::class);
        (new ApplicationWorkflow($entityManager, $periods, $internships))->accept($application);
    }

    public function testAcceptRejectsStudentWithAnActiveInternship(): void
    {
        $student = new Student();
        $period = (new AcademicPeriod())
            ->setName('2026-2027')
            ->setStartsAt(new \DateTimeImmutable('2026-09-01'))
            ->setEndsAt(new \DateTimeImmutable('2027-08-31'));
        $application = (new Application())
            ->setStudent($student)
            ->setOffer((new Offer())->setTitle('Sujet')->setDescription('Description')->setCompany(new Company()));
        $periods = $this->createMock(AcademicPeriodRepository::class);
        $periods->method('findCurrent')->willReturn($period);
        $internships = $this->createMock(InternshipRepository::class);
        $internships->expects(self::once())->method('hasActiveForStudent')->with($student)->willReturn(true);
        $internships->expects(self::never())->method('findForStudentAndPeriod');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $this->expectException(DomainException::class);
        (new ApplicationWorkflow($entityManager, $periods, $internships))->accept($application);
    }

    public function testAcceptConvertsConcurrentDuplicateInternshipIntoDomainRejection(): void
    {
        $application = (new Application())
            ->setStudent(new Student())
            ->setOffer((new Offer())->setTitle('Sujet')->setDescription('Description')->setCompany(new Company()));
        $period = (new AcademicPeriod())
            ->setName('2026-2027')
            ->setStartsAt(new \DateTimeImmutable('2026-09-01'))
            ->setEndsAt(new \DateTimeImmutable('2027-08-31'));

        $periods = $this->createMock(AcademicPeriodRepository::class);
        $periods->method('findCurrent')->willReturn($period);
        $internships = $this->createMock(InternshipRepository::class);
        $internships->method('hasActiveForStudent')->willReturn(false);
        $internships->method('findForStudentAndPeriod')->willReturn(null);

        $uniqueConstraintViolation = $this->createMock(UniqueConstraintViolationException::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(Internship::class));
        $entityManager->expects(self::once())
            ->method('flush')
            ->willThrowException($uniqueConstraintViolation);

        try {
            (new ApplicationWorkflow($entityManager, $periods, $internships))->accept($application);
            self::fail('A duplicate internship must be rejected.');
        } catch (DomainException $exception) {
            self::assertSame(
                'Cet étudiant possède déjà un stage pour la période académique active.',
                $exception->getMessage(),
            );
            self::assertSame($uniqueConstraintViolation, $exception->getPrevious());
            self::assertSame(ApplicationStatus::SUBMITTED, $application->getStatus());
        }
    }
}
