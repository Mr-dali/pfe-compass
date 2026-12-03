<?php

namespace App\Security;

use App\Entity\AcademicSupervisor;
use App\Entity\RiskScore;
use App\Entity\Student;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class RiskScoreVoter extends Voter
{
    public const VIEW = 'RISK_SCORE_VIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::VIEW && $subject instanceof RiskScore;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User || !$subject instanceof RiskScore) {
            return false;
        }

        if ($this->hasRole($user, 'ROLE_ADMIN') || $this->hasRole($user, 'ROLE_ADMINISTRATION')) {
            return true;
        }

        if ($user instanceof Student) {
            return $subject->getStudent() === $user;
        }

        if ($user instanceof AcademicSupervisor) {
            return $subject->getPfeSubject()?->getAcademicSupervisor() === $user;
        }

        return false;
    }

    private function hasRole(User $user, string $role): bool
    {
        return in_array($role, $user->getRoles(), true);
    }
}
