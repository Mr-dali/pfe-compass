<?php

namespace App\Security;

use App\Entity\CompanySupervisor;
use App\Entity\Offer;
use App\Entity\Student;
use App\Enum\OfferStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class OfferVoter extends Voter
{
    public const VIEW = 'OFFER_VIEW';
    public const MANAGE = 'OFFER_MANAGE';
    public const APPLY = 'OFFER_APPLY';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Offer
            && in_array($attribute, [self::VIEW, self::MANAGE, self::APPLY], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof \App\Entity\User || !$subject instanceof Offer || $subject->isDeleted()) {
            return false;
        }

        if ($attribute === self::MANAGE) {
            return $user instanceof CompanySupervisor
                && $user->getCompany() !== null
                && $subject->getCompany() === $user->getCompany();
        }

        if ($attribute === self::APPLY) {
            return $user instanceof Student && $subject->getStatus() === OfferStatus::PUBLISHED;
        }

        return ($user instanceof Student && $subject->getStatus() === OfferStatus::PUBLISHED)
            || ($user instanceof CompanySupervisor
                && $user->getCompany() !== null
                && $subject->getCompany() === $user->getCompany());
    }
}
