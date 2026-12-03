<?php

namespace App\Service;

use App\Entity\Application;
use App\Entity\Internship;
use App\Enum\ApplicationStatus;
use App\Enum\InternshipStatus;
use App\Repository\AcademicPeriodRepository;
use App\Repository\InternshipRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;

class ApplicationWorkflow
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AcademicPeriodRepository $academicPeriods,
        private InternshipRepository $internships
    ) {
    }

    public function accept(Application $application): Internship
    {
        if ($application->getStatus() !== ApplicationStatus::SUBMITTED) {
            throw new DomainException('Cette candidature a déjà été traitée.');
        }

        $period = $this->academicPeriods->findCurrent();
        if ($period === null) {
            throw new DomainException('Aucune période académique active n’est définie.');
        }

        $student = $application->getStudent();
        if ($student === null) {
            throw new DomainException('La candidature ne possède pas d’étudiant associé.');
        }

        if ($this->internships->hasActiveForStudent($student)) {
            throw new DomainException('Cet étudiant possède déjà un stage actif.');
        }

        if ($this->internships->findForStudentAndPeriod($student, $period) !== null) {
            throw new DomainException('Cet étudiant possède déjà un stage pour la période académique active.');
        }

        $offer = $application->getOffer();
        if ($offer === null) {
            throw new DomainException('La candidature ne possède pas d’offre associée.');
        }

        $internship = (new Internship())
            ->setStudent($student)
            ->setOffer($offer)
            ->setAcademicPeriod($period)
            ->setApplication($application)
            ->setStatus(InternshipStatus::AWAITING_AGREEMENT);

        $application->setStatus(ApplicationStatus::ACCEPTED);
        $this->entityManager->persist($internship);
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException $exception) {
            $application->setStatus(ApplicationStatus::SUBMITTED);
            throw new DomainException(
                'Cet étudiant possède déjà un stage pour la période académique active.',
                0,
                $exception,
            );
        }

        return $internship;
    }

    public function reject(Application $application): void
    {
        if ($application->getStatus() !== ApplicationStatus::SUBMITTED) {
            throw new DomainException('Cette candidature a déjà été traitée.');
        }

        $application->setStatus(ApplicationStatus::REJECTED);
        $this->entityManager->flush();
    }
}
