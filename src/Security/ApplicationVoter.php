<?php

namespace App\Security;

use App\Entity\Application;
use App\Entity\CompanySupervisor;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ApplicationVoter extends Voter
{
    public const REVIEW = 'APPLICATION_REVIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::REVIEW && $subject instanceof Application;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        return $user instanceof CompanySupervisor
            && $user->getCompany() !== null
            && $subject instanceof Application
            && $subject->getOffer()?->getCompany() === $user->getCompany();
    }
}
