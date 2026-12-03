<?php

namespace App\Tests\Security;

use App\Entity\AcademicSupervisor;
use App\Entity\PfeSubject;
use App\Entity\RiskScore;
use App\Entity\StaffUser;
use App\Entity\Student;
use App\Security\RiskScoreVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class RiskScoreVoterTest extends TestCase
{
    public function testStudentsAndAcademicSupervisorsCanOnlyViewScoresInTheirScope(): void
    {
        $student = new Student();
        $subject = (new PfeSubject())
            ->setStudent($student)
            ->setAcademicSupervisor(new AcademicSupervisor());
        $score = (new RiskScore())
            ->setStudent($student)
            ->setPfeSubject($subject);
        $voter = new RiskScoreVoter();
        $academic = $subject->getAcademicSupervisor();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($student), $score, [RiskScoreVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token(new Student()), $score, [RiskScoreVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($academic), $score, [RiskScoreVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token(new AcademicSupervisor()), $score, [RiskScoreVoter::VIEW]));
        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            $voter->vote($this->token((new StaffUser())->setRoles(['ROLE_ADMINISTRATION'])), $score, [RiskScoreVoter::VIEW]),
        );
    }

    private function token(\App\Entity\User $user): UsernamePasswordToken
    {
        return new UsernamePasswordToken($user, 'main', $user->getRoles());
    }
}
