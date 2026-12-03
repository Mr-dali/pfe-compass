<?php

namespace App\Tests\Security;

use App\Entity\AcademicSupervisor;
use App\Entity\CompanySupervisor;
use App\Entity\Deliverable;
use App\Entity\Milestone;
use App\Entity\PfeSubject;
use App\Entity\Student;
use App\Security\DeliverableVoter;
use App\Security\MilestoneVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class MilestoneVoterTest extends TestCase
{
    public function testMilestoneAccessIsLimitedToAssignedActors(): void
    {
        $student = new Student();
        $otherStudent = new Student();
        $academic = new AcademicSupervisor();
        $companySupervisor = new CompanySupervisor();
        $subject = (new PfeSubject())
            ->setStudent($student)
            ->setAcademicSupervisor($academic)
            ->setCompanySupervisor($companySupervisor);
        $milestone = (new Milestone())->setPfeSubject($subject);
        $voter = new MilestoneVoter();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($student), $milestone, [MilestoneVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token($otherStudent), $milestone, [MilestoneVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($academic), $milestone, [MilestoneVoter::MANAGE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token($companySupervisor), $milestone, [MilestoneVoter::MANAGE]));
    }

    public function testStudentCanSubmitOnlyWhenMilestoneAcceptsDeliverables(): void
    {
        $student = new Student();
        $milestone = (new Milestone())->setPfeSubject(
            (new PfeSubject())->setStudent($student),
        );
        $deliverable = (new Deliverable())->setMilestone($milestone);
        $voter = new DeliverableVoter();

        $token = $this->token($student);
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $deliverable, [DeliverableVoter::SUBMIT]));

        $milestone->setStatus(\App\Enum\MilestoneStatus::OPEN);
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $deliverable, [DeliverableVoter::SUBMIT]));
    }

    private function token(\App\Entity\User $user): UsernamePasswordToken
    {
        return new UsernamePasswordToken($user, 'main', $user->getRoles());
    }
}
