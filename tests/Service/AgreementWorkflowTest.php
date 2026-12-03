<?php

namespace App\Tests\Service;

use App\Entity\AcademicPeriod;
use App\Entity\Application;
use App\Entity\Company;
use App\Entity\Convention;
use App\Entity\Internship;
use App\Entity\Offer;
use App\Entity\StaffUser;
use App\Entity\Student;
use App\Enum\InternshipStatus;
use App\Service\AgreementWorkflow;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Workflow\Definition;
use Symfony\Component\Workflow\MarkingStore\MethodMarkingStore;
use Symfony\Component\Workflow\Transition;
use Symfony\Component\Workflow\Workflow;

class AgreementWorkflowTest extends TestCase
{
    public function testSubmitAndCorrectionAreRecordedAndReturnToDraft(): void
    {
        $convention = new Convention();
        $actor = new StaffUser();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::exactly(2))->method('flush');
        $workflow = new AgreementWorkflow($entityManager, $this->createWorkflow());

        $workflow->apply($convention, $actor, 'submit');
        $workflow->apply($convention, $actor, 'request_correction', 'Préciser les dates.');

        self::assertSame('draft', $convention->getWorkflowPlace());
        self::assertCount(2, $convention->getDecisions());
        self::assertSame('submit', $convention->getDecisions()->first()->getTransition());
        self::assertSame('submitted', $convention->getDecisions()->first()->getToPlace());
        self::assertSame('Préciser les dates.', $convention->getDecisions()->last()->getComment());
    }

    public function testFinalApprovalActivatesInternshipAndRecordsDecision(): void
    {
        $internship = $this->createInternship();
        $convention = (new Convention())
            ->setInternship($internship)
            ->setWorkflowPlace('academic_approved');
        $actor = new StaffUser();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');

        (new AgreementWorkflow($entityManager, $this->createWorkflow()))
            ->apply($convention, $actor, 'admin_approve', 'Validation finale');

        self::assertSame('validated', $convention->getWorkflowPlace());
        self::assertSame(InternshipStatus::ACTIVE, $internship->getStatus());
        self::assertSame('admin_approve', $convention->getDecisions()->first()->getTransition());
        self::assertSame('Validation finale', $convention->getAdminComments());
    }

    public function testCorrectionRequiresAReason(): void
    {
        $convention = (new Convention())->setWorkflowPlace('submitted');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');

        try {
            (new AgreementWorkflow($entityManager, $this->createWorkflow()))
                ->apply($convention, new StaffUser(), 'request_correction', '  ');
            self::fail('An empty correction reason must be rejected.');
        } catch (DomainException $exception) {
            self::assertSame('Un motif est obligatoire pour demander une correction.', $exception->getMessage());
        }

        self::assertSame('submitted', $convention->getWorkflowPlace());
        self::assertCount(0, $convention->getDecisions());
    }

    public function testCancellationAbandonsAwaitingInternship(): void
    {
        $internship = $this->createInternship();
        $convention = (new Convention())
            ->setInternship($internship)
            ->setWorkflowPlace('submitted');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');

        (new AgreementWorkflow($entityManager, $this->createWorkflow()))
            ->apply($convention, new Student(), 'cancel');

        self::assertSame('cancelled', $convention->getWorkflowPlace());
        self::assertSame(InternshipStatus::ABANDONED, $internship->getStatus());
    }

    private function createWorkflow(): Workflow
    {
        $places = ['draft', 'submitted', 'company_approved', 'academic_approved', 'validated', 'cancelled'];
        $transitions = [
            new Transition('submit', 'draft', 'submitted'),
            new Transition('company_approve', 'submitted', 'company_approved'),
            new Transition('academic_approve', 'company_approved', 'academic_approved'),
            new Transition('admin_approve', 'academic_approved', 'validated'),
            new Transition('company_request_correction', 'submitted', 'draft'),
            new Transition('academic_request_correction', 'company_approved', 'draft'),
            new Transition('admin_request_correction', 'academic_approved', 'draft'),
            new Transition('cancel_draft', 'draft', 'cancelled'),
            new Transition('cancel_submitted', 'submitted', 'cancelled'),
        ];

        return new Workflow(new Definition($places, $transitions, 'draft'), new MethodMarkingStore(true, 'workflowPlace'));
    }

    private function createInternship(): Internship
    {
        return (new Internship())
            ->setStudent(new Student())
            ->setOffer((new Offer())
                ->setTitle('Stage')
                ->setDescription('Description')
                ->setCompany((new Company())->setName('Entreprise')))
            ->setAcademicPeriod((new AcademicPeriod())
                ->setName('2026-2027')
                ->setStartsAt(new \DateTimeImmutable('2026-09-01'))
                ->setEndsAt(new \DateTimeImmutable('2027-08-31')))
            ->setApplication(new Application());
    }
}
