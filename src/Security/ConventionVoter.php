<?php

namespace App\Security;

use App\Entity\AcademicSupervisor;
use App\Entity\CompanySupervisor;
use App\Entity\Convention;
use App\Entity\Internship;
use App\Entity\Student;
use App\Entity\User;
use App\Enum\InternshipStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ConventionVoter extends Voter
{
    public const VIEW = 'CONVENTION_VIEW';
    public const CREATE = 'CONVENTION_CREATE';
    public const EDIT = 'CONVENTION_EDIT';
    public const SUBMIT = 'CONVENTION_SUBMIT';
    public const CANCEL = 'CONVENTION_CANCEL';
    public const COMPANY_APPROVE = 'CONVENTION_COMPANY_APPROVE';
    public const ACADEMIC_APPROVE = 'CONVENTION_ACADEMIC_APPROVE';
    public const ADMIN_APPROVE = 'CONVENTION_ADMIN_APPROVE';
    public const REQUEST_CORRECTION = 'CONVENTION_REQUEST_CORRECTION';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [
            self::VIEW,
            self::CREATE,
            self::EDIT,
            self::SUBMIT,
            self::CANCEL,
            self::COMPANY_APPROVE,
            self::ACADEMIC_APPROVE,
            self::ADMIN_APPROVE,
            self::REQUEST_CORRECTION,
        ], true) && ($subject instanceof Convention || ($attribute === self::CREATE && $subject instanceof Internship));
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if ($attribute === self::CREATE) {
            return $subject instanceof Internship
                && $user instanceof Student
                && $subject->getStudent() === $user
                && $subject->getStatus() === InternshipStatus::AWAITING_AGREEMENT
                && $subject->getConvention() === null;
        }

        if (!$subject instanceof Convention) {
            return false;
        }

        $place = $subject->getWorkflowPlace();
        $studentOwns = $user instanceof Student && $subject->getStudent() === $user;

        return match ($attribute) {
            self::VIEW => $studentOwns
                || ($user instanceof CompanySupervisor && $user->getCompany() === $subject->getCompany())
                || ($user instanceof AcademicSupervisor && $user === $subject->getAcademicSupervisor())
                || $this->hasRole($user, 'ROLE_ADMINISTRATION')
                || $this->hasRole($user, 'ROLE_ADMIN'),
            self::EDIT => $studentOwns && $place === 'draft',
            self::SUBMIT => $studentOwns && $place === 'draft',
            self::CANCEL => $studentOwns && in_array($place, ['draft', 'submitted'], true),
            self::COMPANY_APPROVE => $place === 'submitted'
                && $user instanceof CompanySupervisor
                && $user->getCompany() === $subject->getCompany(),
            self::ACADEMIC_APPROVE => $place === 'company_approved'
                && $user instanceof AcademicSupervisor
                && $user === $subject->getAcademicSupervisor(),
            self::ADMIN_APPROVE => $place === 'academic_approved'
                && $subject->getInternship() !== null
                && $this->hasRole($user, 'ROLE_ADMINISTRATION'),
            self::REQUEST_CORRECTION => $this->canRequestCorrection($user, $subject, $place),
            default => false,
        };
    }

    private function canRequestCorrection(User $user, Convention $convention, string $place): bool
    {
        return ($place === 'submitted'
                && $user instanceof CompanySupervisor
                && $user->getCompany() === $convention->getCompany())
            || ($place === 'company_approved'
                && $user instanceof AcademicSupervisor
                && $user === $convention->getAcademicSupervisor())
            || ($place === 'academic_approved'
                && $this->hasRole($user, 'ROLE_ADMINISTRATION'));
    }

    private function hasRole(User $user, string $role): bool
    {
        return in_array($role, $user->getRoles(), true);
    }
}
