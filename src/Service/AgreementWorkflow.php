<?php

namespace App\Service;

use App\Entity\AgreementValidation;
use App\Entity\Convention;
use App\Entity\User;
use App\Enum\InternshipStatus;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use Symfony\Component\Workflow\WorkflowInterface;

class AgreementWorkflow
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private WorkflowInterface $convention_workflow,
    ) {
    }

    public function apply(Convention $convention, User $actor, string $transition, ?string $comment = null): void
    {
        $comment = $comment !== null ? trim($comment) : null;
        if ($transition === 'request_correction' && ($comment === null || $comment === '')) {
            throw new DomainException('Un motif est obligatoire pour demander une correction.');
        }

        if ($transition === 'admin_approve' && $convention->getInternship() === null) {
            throw new DomainException('Cette convention n’est pas associée à un stage.');
        }

        $workflowTransition = match ([$transition, $convention->getWorkflowPlace()]) {
            ['request_correction', 'submitted'] => 'company_request_correction',
            ['request_correction', 'company_approved'] => 'academic_request_correction',
            ['request_correction', 'academic_approved'] => 'admin_request_correction',
            ['cancel', 'draft'] => 'cancel_draft',
            ['cancel', 'submitted'] => 'cancel_submitted',
            default => $transition,
        };

        if (!$this->convention_workflow->can($convention, $workflowTransition)) {
            throw new DomainException('Cette action n’est pas autorisée pour le statut actuel de la convention.');
        }

        $fromPlace = $convention->getWorkflowPlace();
        $this->convention_workflow->apply($convention, $workflowTransition);
        $toPlace = $convention->getWorkflowPlace();
        $now = new \DateTimeImmutable();

        if ($transition === 'company_approve') {
            $convention->setCompanyComments($comment);
            $convention->setCompanyValidatedAt($now);
        } elseif ($transition === 'academic_approve') {
            $convention->setAcademicComments($comment);
            $convention->setAcademicValidatedAt($now);
        } elseif ($transition === 'admin_approve') {
            $convention->setAdminComments($comment);
            $convention->setAdminValidatedAt($now);
            $convention->getInternship()?->setStatus(InternshipStatus::ACTIVE);
        } elseif ($transition === 'request_correction') {
            if ($fromPlace === 'submitted') {
                $convention->setCompanyComments($comment);
            } elseif ($fromPlace === 'company_approved') {
                $convention->setAcademicComments($comment);
            } else {
                $convention->setAdminComments($comment);
            }
        } elseif ($transition === 'cancel' && $convention->getInternship() !== null) {
            $convention->getInternship()->setStatus(InternshipStatus::ABANDONED);
        }

        $convention->setUpdatedAt($now);
        $convention->addDecision(new AgreementValidation($transition, $fromPlace, $toPlace, $actor, $comment));
        $this->entityManager->flush();
    }
}
