<?php

namespace App\Service;

use App\Entity\DefenseEntity;
use App\Enum\DefenseStatus;
use DomainException;
use Symfony\Component\Workflow\WorkflowInterface;

class DefenseWorkflow
{
    public function __construct(private WorkflowInterface $defense_workflow)
    {
    }

    public function plan(DefenseEntity $defense): void
    {
        $this->apply($defense, 'plan');
    }

    public function publish(DefenseEntity $defense): void
    {
        $transition = match ($defense->getStatus()) {
            DefenseStatus::PLANNED => 'publish',
            DefenseStatus::RESCHEDULED => 'republish',
            default => throw new DomainException('Cette soutenance ne peut pas être publiée dans son état actuel.'),
        };

        $this->apply($defense, $transition);
    }

    public function reschedule(DefenseEntity $defense): void
    {
        $transition = match ($defense->getStatus()) {
            DefenseStatus::PUBLISHED => 'reschedule',
            DefenseStatus::RESCHEDULED => 'reschedule_again',
            default => throw new DomainException('Cette soutenance ne peut pas être replanifiée dans son état actuel.'),
        };

        $this->apply($defense, $transition);
    }

    public function complete(DefenseEntity $defense): void
    {
        $transition = match ($defense->getStatus()) {
            DefenseStatus::PUBLISHED => 'complete_published',
            DefenseStatus::RESCHEDULED => 'complete_rescheduled',
            default => throw new DomainException('Cette soutenance ne peut pas être terminée dans son état actuel.'),
        };

        $this->apply($defense, $transition);
    }

    private function apply(DefenseEntity $defense, string $transition): void
    {
        if (!$this->defense_workflow->can($defense, $transition)) {
            throw new DomainException('Cette transition n’est pas autorisée pour le statut actuel de la soutenance.');
        }

        $this->defense_workflow->apply($defense, $transition);
    }
}
