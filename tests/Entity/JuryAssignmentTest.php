<?php

namespace App\Tests\Entity;

use App\Entity\AcademicSupervisor;
use App\Entity\DefenseEntity;
use App\Entity\Student;
use App\Enum\JuryRole;
use PHPUnit\Framework\TestCase;

class JuryAssignmentTest extends TestCase
{
    public function testAssignmentHasRoleAndDuplicateRoleIsRejected(): void
    {
        $supervisor = new AcademicSupervisor();
        $defense = new DefenseEntity();
        $defense->addJuryAssignment($supervisor, JuryRole::ACADEMIC_SUPERVISOR);

        self::assertCount(1, $defense->getJuryAssignments());
        self::assertSame(JuryRole::ACADEMIC_SUPERVISOR, $defense->getJuryAssignments()->first()->getRole());
        self::assertSame($supervisor, $defense->getJuryMembers()->first());

        $this->expectException(\DomainException::class);
        $defense->addJuryAssignment(new AcademicSupervisor(), JuryRole::ACADEMIC_SUPERVISOR);
    }

    public function testCandidateCannotBeAddedAsAJuryMember(): void
    {
        $this->expectException(\DomainException::class);
        (new DefenseEntity())->addJuryMember(new Student());
    }
}
