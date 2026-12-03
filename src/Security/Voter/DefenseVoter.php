<?php

namespace App\Security\Voter;

use App\Entity\DefenseEntity;
use App\Entity\User;
use App\Enum\DefenseStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class DefenseVoter extends Voter
{
    public const VIEW = 'DEFENSE_VIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::VIEW && $subject instanceof DefenseEntity;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)
            || in_array('ROLE_ADMINISTRATION', $user->getRoles(), true)) {
            return true;
        }

        if (!in_array($subject->getStatus(), [
            DefenseStatus::PUBLISHED,
            DefenseStatus::RESCHEDULED,
            DefenseStatus::COMPLETED,
        ], true)) {
            return false;
        }

        return $subject->getStudent() === $user || $subject->getJuryMembers()->contains($user);
    }
}
