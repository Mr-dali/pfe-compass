<?php

namespace App\Service;

use App\Entity\Milestone;
use App\Enum\MilestoneStatus;
use DomainException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Workflow\WorkflowInterface;

class MilestoneWorkflow
{
    public function __construct(
        private WorkflowInterface $milestone_workflow,
        private ?JournalService $journal = null,
        private ?TokenStorageInterface $tokens = null,
    ) {
    }

    public function open(Milestone $milestone): void
    {
        $this->apply($milestone, 'open');
    }

    public function submit(Milestone $milestone): void
    {
        $transition = match ($milestone->getStatus()) {
            MilestoneStatus::OPEN => 'submit',
            MilestoneStatus::OVERDUE => 'submit_overdue',
            MilestoneStatus::REVISION_REQUESTED => 'resubmit',
            default => throw new DomainException('Ce jalon ne peut pas recevoir de livrable dans son état actuel.'),
        };

        $this->apply($milestone, $transition);
        $milestone->setCompletedDate(null);
    }

    public function validate(Milestone $milestone): void
    {
        $this->apply($milestone, 'validate');
        $milestone->setCompletedDate(new \DateTimeImmutable('today'));
    }

    public function requestRevision(Milestone $milestone): void
    {
        $this->apply($milestone, 'request_revision');
        $milestone->setCompletedDate(null);
    }

    public function markOverdue(Milestone $milestone): void
    {
        if ($milestone->getDueDate() === null || $milestone->getDueDate() >= new \DateTimeImmutable('today')) {
            throw new DomainException('Seul un jalon ouvert dont l’échéance est passée peut être marqué en retard.');
        }

        $this->apply($milestone, 'mark_overdue');
    }

    private function apply(Milestone $milestone, string $transition): void
    {
        if (!$this->milestone_workflow->can($milestone, $transition)) {
            throw new DomainException('Cette transition n’est pas autorisée pour le statut actuel du jalon.');
        }

        $previousStatus = $milestone->getStatus();
        $this->milestone_workflow->apply($milestone, $transition);
        $milestone->setUpdatedAt(new \DateTimeImmutable());
        $subject = $milestone->getPfeSubject();
        if ($subject !== null && $this->journal !== null && $previousStatus !== $milestone->getStatus()) {
            $actor = $this->tokens?->getToken()?->getUser();
            $this->journal->record(
                $subject,
                'Statut de jalon modifié',
                $actor instanceof \App\Entity\User ? $actor : null,
                $previousStatus->value.' → '.$milestone->getStatus()->value,
            );
        }
    }
}
