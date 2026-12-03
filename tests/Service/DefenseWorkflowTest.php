<?php

namespace App\Tests\Service;

use App\Entity\DefenseEntity;
use App\Enum\DefenseStatus;
use App\Service\DefenseWorkflow;
use DomainException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Workflow\Definition;
use Symfony\Component\Workflow\MarkingStore\MethodMarkingStore;
use Symfony\Component\Workflow\Transition;
use Symfony\Component\Workflow\Workflow;

class DefenseWorkflowTest extends TestCase
{
    public function testDefenseCanBePlannedPublishedRescheduledAndCompleted(): void
    {
        $defense = new DefenseEntity();
        $workflow = new DefenseWorkflow($this->createWorkflow());

        $workflow->plan($defense);
        self::assertSame(DefenseStatus::PLANNED, $defense->getStatus());

        $workflow->publish($defense);
        self::assertSame(DefenseStatus::PUBLISHED, $defense->getStatus());

        $workflow->reschedule($defense);
        self::assertSame(DefenseStatus::RESCHEDULED, $defense->getStatus());

        $workflow->reschedule($defense);
        self::assertSame(DefenseStatus::RESCHEDULED, $defense->getStatus());

        $workflow->publish($defense);
        self::assertSame(DefenseStatus::PUBLISHED, $defense->getStatus());

        $workflow->complete($defense);
        self::assertSame(DefenseStatus::COMPLETED, $defense->getStatus());
    }

    public function testUnpublishedDefenseCannotBeCompleted(): void
    {
        $this->expectException(DomainException::class);

        (new DefenseWorkflow($this->createWorkflow()))->complete(new DefenseEntity());
    }

    private function createWorkflow(): Workflow
    {
        $transitions = [
            new Transition('plan', 'TO_PLAN', 'PLANNED'),
            new Transition('publish', 'PLANNED', 'PUBLISHED'),
            new Transition('reschedule', 'PUBLISHED', 'RESCHEDULED'),
            new Transition('reschedule_again', 'RESCHEDULED', 'RESCHEDULED'),
            new Transition('republish', 'RESCHEDULED', 'PUBLISHED'),
            new Transition('complete_published', 'PUBLISHED', 'COMPLETED'),
            new Transition('complete_rescheduled', 'RESCHEDULED', 'COMPLETED'),
        ];

        return new Workflow(
            new Definition(['TO_PLAN', 'PLANNED', 'PUBLISHED', 'RESCHEDULED', 'COMPLETED'], $transitions, 'TO_PLAN'),
            new MethodMarkingStore(true, 'workflowPlace'),
        );
    }
}
