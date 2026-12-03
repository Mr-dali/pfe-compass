<?php

namespace App\Tests\Service;

use App\Entity\Deliverable;
use App\Entity\Milestone;
use App\Entity\StaffUser;
use App\Entity\PfeSubject;
use App\Enum\DeliverableStatus;
use App\Enum\MilestoneStatus;
use App\Repository\DeliverableRepository;
use App\Service\DeliverableWorkflow;
use App\Service\MilestoneWorkflow;
use App\Service\JournalService;
use DomainException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Workflow\Definition;
use Symfony\Component\Workflow\MarkingStore\MethodMarkingStore;
use Symfony\Component\Workflow\Transition;
use Symfony\Component\Workflow\Workflow;

class MilestoneWorkflowTest extends TestCase
{
    public function testWorkflowTransitionsAreRecordedInThePfeJournal(): void
    {
        $subject = new PfeSubject();
        $milestone = (new Milestone())
            ->setPfeSubject($subject)
            ->setStatus(MilestoneStatus::PLANNED);
        $journal = $this->createMock(JournalService::class);
        $journal->expects(self::once())->method('record')->with(
            $subject,
            'Statut de jalon modifié',
            null,
            'PLANNED → OPEN',
        );

        (new MilestoneWorkflow($this->createWorkflow(), $journal))->open($milestone);

        self::assertSame(MilestoneStatus::OPEN, $milestone->getStatus());
    }

    public function testSubmissionCanBeReturnedForCorrectionAndResubmitted(): void
    {
        $milestone = (new Milestone())
            ->setStatus(MilestoneStatus::OPEN)
            ->setDueDate(new \DateTimeImmutable('today'));
        $workflow = new MilestoneWorkflow($this->createWorkflow());

        $workflow->submit($milestone);
        self::assertSame(MilestoneStatus::SUBMITTED, $milestone->getStatus());

        $workflow->requestRevision($milestone);
        self::assertSame(MilestoneStatus::REVISION_REQUESTED, $milestone->getStatus());

        $deliverables = $this->createMock(DeliverableRepository::class);
        $deliverables->expects(self::once())->method('nextVersion')->with($milestone)->willReturn(2);
        $deliverableWorkflow = new DeliverableWorkflow($deliverables, $workflow);
        $deliverable = (new Deliverable())->setTitle('Correction')->setFilePath('private.pdf');
        $deliverableWorkflow->submit($milestone, $deliverable);

        self::assertSame(MilestoneStatus::SUBMITTED, $milestone->getStatus());
        self::assertSame(2, $deliverable->getVersion());
        self::assertSame(DeliverableStatus::SUBMITTED, $deliverable->getStatus());
    }

    public function testOverdueTransitionRejectsAnUnexpiredMilestone(): void
    {
        $milestone = (new Milestone())
            ->setStatus(MilestoneStatus::OPEN)
            ->setDueDate(new \DateTimeImmutable('tomorrow'));

        $this->expectException(DomainException::class);
        (new MilestoneWorkflow($this->createWorkflow()))->markOverdue($milestone);
    }

    public function testCorrectionDecisionRequiresCommentsAndReturnsMilestoneForResubmission(): void
    {
        $milestone = (new Milestone())->setStatus(MilestoneStatus::SUBMITTED);
        $deliverable = (new Deliverable())
            ->setMilestone($milestone)
            ->setStatus(DeliverableStatus::SUBMITTED);
        $workflow = new DeliverableWorkflow(
            $this->createMock(DeliverableRepository::class),
            new MilestoneWorkflow($this->createWorkflow()),
        );

        try {
            $workflow->evaluate($deliverable, new StaffUser(), DeliverableStatus::REVISION_REQUESTED, null, '  ');
            self::fail('A correction decision must include comments.');
        } catch (DomainException $exception) {
            self::assertSame('Un commentaire est obligatoire pour demander une correction.', $exception->getMessage());
        }

        self::assertSame(MilestoneStatus::SUBMITTED, $milestone->getStatus());
        $workflow->evaluate($deliverable, new StaffUser(), DeliverableStatus::REVISION_REQUESTED, 12.5, 'Préciser les résultats.');

        self::assertSame(MilestoneStatus::REVISION_REQUESTED, $milestone->getStatus());
        self::assertSame(DeliverableStatus::REVISION_REQUESTED, $deliverable->getStatus());
        self::assertSame('Préciser les résultats.', $deliverable->getEvaluatorComments());
    }

    private function createWorkflow(): Workflow
    {
        $places = ['PLANNED', 'OPEN', 'SUBMITTED', 'VALIDATED', 'REVISION_REQUESTED', 'OVERDUE'];
        $transitions = [
            new Transition('open', 'PLANNED', 'OPEN'),
            new Transition('submit', 'OPEN', 'SUBMITTED'),
            new Transition('submit_overdue', 'OVERDUE', 'SUBMITTED'),
            new Transition('resubmit', 'REVISION_REQUESTED', 'SUBMITTED'),
            new Transition('validate', 'SUBMITTED', 'VALIDATED'),
            new Transition('request_revision', 'SUBMITTED', 'REVISION_REQUESTED'),
            new Transition('mark_overdue', 'OPEN', 'OVERDUE'),
        ];

        return new Workflow(
            new Definition($places, $transitions, 'PLANNED'),
            new MethodMarkingStore(true, 'workflowPlace'),
        );
    }
}
