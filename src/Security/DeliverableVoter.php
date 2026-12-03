<?php

namespace App\Security;

use App\Entity\AcademicSupervisor;
use App\Entity\CompanySupervisor;
use App\Entity\Deliverable;
use App\Entity\Student;
use App\Entity\User;
use App\Enum\DeliverableStatus;
use App\Enum\MilestoneStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class DeliverableVoter extends Voter
{
    public const VIEW = 'DELIVERABLE_VIEW';
    public const SUBMIT = 'DELIVERABLE_SUBMIT';
    public const EVALUATE = 'DELIVERABLE_EVALUATE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Deliverable
            && in_array($attribute, [self::VIEW, self::SUBMIT, self::EVALUATE], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User || !$subject instanceof Deliverable) {
            return false;
        }

        $milestone = $subject->getMilestone();
        $pfeSubject = $milestone?->getPfeSubject();
        if ($milestone === null || $pfeSubject === null) {
            return false;
        }

        $isStudent = $user instanceof Student && $pfeSubject->getStudent() === $user;
        $isAcademicSupervisor = $user instanceof AcademicSupervisor && $pfeSubject->getAcademicSupervisor() === $user;
        $isCompanySupervisor = $user instanceof CompanySupervisor && $pfeSubject->getCompanySupervisor() === $user;

        return match ($attribute) {
            self::VIEW => $isStudent || $isAcademicSupervisor || $isCompanySupervisor
                || $this->hasRole($user, 'ROLE_ADMINISTRATION')
                || $this->hasRole($user, 'ROLE_ADMIN'),
            self::SUBMIT => $isStudent
                && in_array($milestone->getStatus(), [MilestoneStatus::OPEN, MilestoneStatus::OVERDUE, MilestoneStatus::REVISION_REQUESTED], true),
            self::EVALUATE => ($isAcademicSupervisor || $isCompanySupervisor)
                && $milestone->getStatus() === MilestoneStatus::SUBMITTED
                && $subject->getStatus() === DeliverableStatus::SUBMITTED,
            default => false,
        };
    }

    private function hasRole(User $user, string $role): bool
    {
        return in_array($role, $user->getRoles(), true);
    }
}
