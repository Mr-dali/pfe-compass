<?php

namespace App\Tests\Security;

use App\Entity\AcademicSupervisor;
use App\Entity\Company;
use App\Entity\CompanySupervisor;
use App\Entity\Convention;
use App\Entity\Internship;
use App\Entity\StaffUser;
use App\Entity\Student;
use App\Enum\InternshipStatus;
use App\Entity\User;
use App\Security\ConventionVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class ConventionVoterTest extends TestCase
{
    public function testStudentCanCreateOnlyForTheirAwaitingInternship(): void
    {
        $student = new Student();
        $internship = (new Internship())
            ->setStudent($student)
            ->setStatus(InternshipStatus::AWAITING_AGREEMENT);
        $voter = new ConventionVoter();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($student), $internship, [ConventionVoter::CREATE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token(new Student()), $internship, [ConventionVoter::CREATE]));

        $internship->setConvention(new Convention());
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token($student), $internship, [ConventionVoter::CREATE]));
    }

    public function testStudentCanEditOnlyTheirOwnDraftAndCancelSubmittedAgreement(): void
    {
        $student = new Student();
        $otherStudent = new Student();
        $convention = (new Convention())
            ->setStudent($student)
            ->setWorkflowPlace('draft');
        $voter = new ConventionVoter();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($student), $convention, [ConventionVoter::EDIT]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token($otherStudent), $convention, [ConventionVoter::EDIT]));

        $convention->setWorkflowPlace('submitted');
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token($student), $convention, [ConventionVoter::EDIT]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($student), $convention, [ConventionVoter::CANCEL]));
    }

    public function testCompanyApprovalIsLimitedToCompanyAndExpectedStage(): void
    {
        $company = (new Company())->setName('Company A');
        $otherCompany = (new Company())->setName('Company B');
        $supervisor = (new CompanySupervisor())->setCompany($company);
        $otherSupervisor = (new CompanySupervisor())->setCompany($otherCompany);
        $convention = (new Convention())
            ->setCompany($company)
            ->setWorkflowPlace('submitted');
        $voter = new ConventionVoter();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($supervisor), $convention, [ConventionVoter::COMPANY_APPROVE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token($otherSupervisor), $convention, [ConventionVoter::COMPANY_APPROVE]));

        $convention->setWorkflowPlace('company_approved');
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token($supervisor), $convention, [ConventionVoter::COMPANY_APPROVE]));
    }

    public function testAcademicAndAdministrationApprovalsUseTheirOwnStages(): void
    {
        $academic = new AcademicSupervisor();
        $otherAcademic = new AcademicSupervisor();
        $convention = (new Convention())
            ->setAcademicSupervisor($academic)
            ->setWorkflowPlace('company_approved');
        $voter = new ConventionVoter();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($academic), $convention, [ConventionVoter::ACADEMIC_APPROVE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token($otherAcademic), $convention, [ConventionVoter::ACADEMIC_APPROVE]));

        $convention->setWorkflowPlace('academic_approved');
        $convention->setInternship(new Internship());
        $administration = (new StaffUser())->setRoles(['ROLE_ADMINISTRATION']);
        $technicalAdmin = (new StaffUser())->setRoles(['ROLE_ADMIN']);
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($administration), $convention, [ConventionVoter::ADMIN_APPROVE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token($technicalAdmin), $convention, [ConventionVoter::ADMIN_APPROVE]));
    }

    private function token(User $user): UsernamePasswordToken
    {
        return new UsernamePasswordToken($user, 'main', $user->getRoles());
    }
}
