<?php

namespace App\Security;

use App\Entity\AcademicSupervisor;
use App\Entity\CompanySupervisor;
use App\Entity\Milestone;
use App\Entity\PfeSubject;
use App\Entity\Student;
use App\Entity\User;
use App\Enum\MilestoneStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class MilestoneVoter extends Voter
{
    public const VIEW = 'MILESTONE_VIEW';
    public const CREATE = 'MILESTONE_CREATE';
    public const MANAGE = 'MILESTONE_MANAGE';
    public const OPEN = 'MILESTONE_OPEN';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::CREATE, self::MANAGE, self::OPEN], true)
            && ($subject instanceof Milestone || ($attribute === self::CREATE && $subject instanceof PfeSubject));
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if ($attribute === self::CREATE) {
            return $subject instanceof PfeSubject && $this->canManageSubject($user, $subject);
        }

        if (!$subject instanceof Milestone || $subject->getPfeSubject() === null) {
            return false;
        }

        $pfeSubject = $subject->getPfeSubject();
        $isManager = $this->canManageSubject($user, $pfeSubject);

        return match ($attribute) {
            self::VIEW => $isManager
                || ($user instanceof Student && $pfeSubject->getStudent() === $user)
                || ($user instanceof CompanySupervisor && $pfeSubject->getCompanySupervisor() === $user),
            self::MANAGE => $isManager,
            self::OPEN => $isManager && $subject->getStatus() === MilestoneStatus::PLANNED,
            default => false,
        };
    }

    public function canManageSubject(User $user, PfeSubject $pfeSubject): bool
    {
        return ($user instanceof AcademicSupervisor && $pfeSubject->getAcademicSupervisor() === $user)
            || $this->hasRole($user, 'ROLE_ADMINISTRATION')
            || $this->hasRole($user, 'ROLE_ADMIN');
    }

    private function hasRole(User $user, string $role): bool
    {
        return in_array($role, $user->getRoles(), true);
    }
}
