<?php

namespace App\Service;

use App\Entity\Deliverable;
use App\Entity\Milestone;
use App\Entity\User;
use App\Enum\DeliverableStatus;
use App\Enum\MilestoneStatus;
use App\Repository\DeliverableRepository;
use DomainException;

class DeliverableWorkflow
{
    public function __construct(
        private DeliverableRepository $deliverables,
        private MilestoneWorkflow $milestoneWorkflow,
    ) {
    }

    public function submit(Milestone $milestone, Deliverable $deliverable): void
    {
        $this->milestoneWorkflow->submit($milestone);
        $deliverable
            ->setMilestone($milestone)
            ->setVersion($this->deliverables->nextVersion($milestone))
            ->setStatus(DeliverableStatus::SUBMITTED)
            ->setScore(null)
            ->setEvaluatorComments(null)
            ->setEvaluator(null)
            ->setEvaluatedAt(null);
    }

    public function evaluate(
        Deliverable $deliverable,
        User $evaluator,
        DeliverableStatus $decision,
        ?float $score,
        ?string $comments,
    ): void {
        $milestone = $deliverable->getMilestone();
        if ($milestone === null || $milestone->getStatus() !== MilestoneStatus::SUBMITTED) {
            throw new DomainException('Ce livrable n’est pas en attente d’évaluation.');
        }

        if ($deliverable->getStatus() !== DeliverableStatus::SUBMITTED) {
            throw new DomainException('Ce livrable a déjà été évalué.');
        }

        if (!in_array($decision, [DeliverableStatus::VALIDATED, DeliverableStatus::REVISION_REQUESTED], true)) {
            throw new DomainException('La décision d’évaluation est invalide.');
        }

        $comments = $comments !== null ? trim($comments) : null;
        if ($decision === DeliverableStatus::REVISION_REQUESTED && ($comments === null || $comments === '')) {
            throw new DomainException('Un commentaire est obligatoire pour demander une correction.');
        }

        if ($score !== null && ($score < 0 || $score > 20)) {
            throw new DomainException('La note doit être comprise entre 0 et 20.');
        }

        if ($decision === DeliverableStatus::VALIDATED) {
            $this->milestoneWorkflow->validate($milestone);
        } else {
            $this->milestoneWorkflow->requestRevision($milestone);
        }

        $deliverable
            ->setStatus($decision)
            ->setEvaluator($evaluator)
            ->setEvaluatorComments($comments)
            ->setScore($score)
            ->setEvaluatedAt(new \DateTimeImmutable());
    }
}
