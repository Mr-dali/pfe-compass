<?php

namespace App\Tests\Service;

use App\Entity\AcademicSupervisor;
use App\Entity\DefenseAvailability;
use App\Entity\DefenseEntity;
use App\Entity\DefenseRoom;
use App\Entity\PfeSubject;
use App\Entity\Student;
use App\Enum\DefenseStatus;
use App\Repository\DefenseAvailabilityRepository;
use App\Repository\DefenseEntityRepository;
use App\Repository\DefenseRoomRepository;
use App\Repository\PfeSubjectRepository;
use App\Service\DefenseScheduler;
use App\Service\DefenseWorkflow;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Workflow\Definition;
use Symfony\Component\Workflow\MarkingStore\MethodMarkingStore;
use Symfony\Component\Workflow\Transition;
use Symfony\Component\Workflow\Workflow;

class DefenseSchedulerTest extends TestCase
{
    public function testSchedulerReturnsOnlyNewDefensesAndSkipsPersistedRoomConflicts(): void
    {
        $date = (new \DateTimeImmutable('+10 days'))->setTime(0, 0);
        $student = new Student();
        $academic = new AcademicSupervisor();
        $pfe = (new PfeSubject())
            ->setTitle('Sujet de test')
            ->setStudent($student)
            ->setAcademicSupervisor($academic);
        $room = (new DefenseRoom())->setCapacity(1);
        $secondRoom = new DefenseRoom();
        $roomConflict = (new DefenseEntity())
            ->setDefenseDate(new \DateTimeImmutable($date->format('Y-m-d') . ' 09:00'))
            ->setDefenseRoom($room)
            ->setStatus(DefenseStatus::PLANNED);
        $juryConflict = (new DefenseEntity())
            ->setDefenseDate(new \DateTimeImmutable($date->format('Y-m-d') . ' 09:00'))
            ->setDefenseRoom($secondRoom)
            ->setStatus(DefenseStatus::PLANNED)
            ->addJuryMember($academic);

        $availabilityRepository = $this->createMock(DefenseAvailabilityRepository::class);
        $availabilityRepository
            ->expects(self::exactly(2))
            ->method('findByUser')
            ->willReturnCallback(static function ($user) use ($student, $academic, $date): array {
                self::assertContains($user, [$student, $academic]);

                return [
                    (new DefenseAvailability())
                        ->setUser($user)
                        ->setDate($date)
                        ->setStartTime(new \DateTimeImmutable('1970-01-01 09:00'))
                        ->setEndTime(new \DateTimeImmutable('1970-01-01 11:00')),
                ];
            });

        $pfeRepository = $this->createMock(PfeSubjectRepository::class);
        $pfeRepository->method('findBy')->willReturn([$pfe]);
        $roomRepository = $this->createMock(DefenseRoomRepository::class);
        $roomRepository->method('findAll')->willReturn([$room, $secondRoom]);
        $defenseRepository = $this->createMock(DefenseEntityRepository::class);
        $defenseRepository->method('findAll')->willReturn([$roomConflict, $juryConflict]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(DefenseEntity::class));
        $entityManager->expects(self::once())->method('flush');

        $scheduler = new DefenseScheduler(
            $entityManager,
            $pfeRepository,
            $roomRepository,
            $availabilityRepository,
            $defenseRepository,
            new DefenseWorkflow($this->createWorkflow()),
        );

        $result = $scheduler->schedule();

        self::assertSame(1, $result['scheduled']);
        self::assertSame(0, $result['failed']);
        self::assertCount(1, $scheduler->getScheduledDefenses());
        self::assertSame('10:00', $scheduler->getScheduledDefenses()[0]->getDefenseDate()?->format('H:i'));
        self::assertSame($secondRoom, $scheduler->getScheduledDefenses()[0]->getDefenseRoom());
        self::assertSame(DefenseStatus::PLANNED, $scheduler->getScheduledDefenses()[0]->getStatus());

        $secondRun = $scheduler->schedule();
        self::assertSame(0, $secondRun['scheduled']);
        self::assertSame([], $scheduler->getScheduledDefenses());
    }

    private function createWorkflow(): Workflow
    {
        return new Workflow(
            new Definition(['TO_PLAN', 'PLANNED'], [new Transition('plan', 'TO_PLAN', 'PLANNED')], 'TO_PLAN'),
            new MethodMarkingStore(true, 'workflowPlace'),
        );
    }
}
