<?php

namespace App\Tests\Security;

use App\Entity\AcademicSupervisor;
use App\Entity\DefenseEntity;
use App\Entity\PfeSubject;
use App\Entity\StaffUser;
use App\Entity\Student;
use App\Enum\DefenseStatus;
use App\Security\Voter\DefenseVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class DefenseVoterTest extends TestCase
{
    public function testOnlyParticipantsCanViewPublishedDefenses(): void
    {
        $student = new Student();
        $academic = new AcademicSupervisor();
        $defense = (new DefenseEntity())
            ->setPfeSubject((new PfeSubject())->setStudent($student))
            ->setStatus(DefenseStatus::PUBLISHED)
            ->addJuryMember($academic);
        $voter = new DefenseVoter();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($student), $defense, [DefenseVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($academic), $defense, [DefenseVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token(new Student()), $defense, [DefenseVoter::VIEW]));

        $defense->setStatus(DefenseStatus::PLANNED);
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token($student), $defense, [DefenseVoter::VIEW]));
        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            $voter->vote($this->token((new StaffUser())->setRoles(['ROLE_ADMINISTRATION'])), $defense, [DefenseVoter::VIEW]),
        );
    }

    private function token(\App\Entity\User $user): UsernamePasswordToken
    {
        return new UsernamePasswordToken($user, 'main', $user->getRoles());
    }
}
