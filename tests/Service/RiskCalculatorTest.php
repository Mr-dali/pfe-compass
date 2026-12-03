<?php

namespace App\Tests\Service;

use App\Entity\Milestone;
use App\Entity\PfeSubject;
use App\Entity\RiskScore;
use App\Entity\RiskRule;
use App\Entity\RiskSnapshot;
use App\Entity\Student;
use App\Enum\MilestoneStatus;
use App\Repository\PfeSubjectRepository;
use App\Repository\RiskScoreRepository;
use App\Repository\RiskRuleRepository;
use App\Repository\StudentRepository;
use App\Service\NotificationService;
use App\Service\RiskCalculator;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class RiskCalculatorTest extends TestCase
{
    public function testHighRiskAlertIsSentOnceWhenScoreCrossesThreshold(): void
    {
        $student = new Student();
        $subject = (new PfeSubject())
            ->setStudent($student)
            ->setStatus('In Progress');
        $subject->addMilestone((new Milestone())
            ->setStatus(MilestoneStatus::OVERDUE)
            ->setDueDate(new \DateTimeImmutable('yesterday')));
        $existingScore = (new RiskScore())
            ->setStudent($student)
            ->setPfeSubject($subject)
            ->setRiskLevel('Medium');

        $subjects = $this->createMock(PfeSubjectRepository::class);
        $subjects->expects(self::exactly(2))->method('findActiveForStudent')->with($student)->willReturn($subject);
        $scores = $this->createMock(RiskScoreRepository::class);
        $scores->expects(self::exactly(2))->method('findLatestByStudent')->with($student)->willReturn($existingScore);
        $students = $this->createMock(StudentRepository::class);
        $rules = $this->createMock(RiskRuleRepository::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::exactly(4))
            ->method('persist')
            ->willReturnCallback(static function (object $entity): void {
                if ($entity instanceof RiskScore) {
                    $id = new \ReflectionProperty(RiskScore::class, 'id');
                    $id->setValue($entity, 42);
                }
            });
        $entityManager->expects(self::exactly(3))->method('flush');
        $entityManager->expects(self::exactly(2))
            ->method('wrapInTransaction')
            ->willReturnCallback(static function (callable $callback) use ($entityManager): mixed {
                $result = $callback($entityManager);
                $entityManager->flush();

                return $result;
            });
        $notifications = $this->createMock(NotificationService::class);
        $notifications->expects(self::once())
            ->method('riskAlert')
            ->with($student, 63, 'High', 42);

        $calculator = new RiskCalculator($entityManager, $students, $subjects, $scores, $rules, $notifications);
        $firstResult = $calculator->calculateForStudent($student);
        $secondResult = $calculator->calculateForStudent($student);

        self::assertSame($existingScore, $firstResult);
        self::assertSame($existingScore, $secondResult);
        self::assertSame(63, $existingScore->getScore());
        self::assertSame('High', $existingScore->getRiskLevel());
    }

    public function testNoActivePfeReusesExistingUnassignedRiskScore(): void
    {
        $student = new Student();
        $existingScore = (new RiskScore())
            ->setStudent($student)
            ->setPfeSubject(null)
            ->setScore(65)
            ->setRiskLevel('High');
        $subjects = $this->createMock(PfeSubjectRepository::class);
        $subjects->expects(self::exactly(2))->method('findActiveForStudent')->with($student)->willReturn(null);
        $scores = $this->createMock(RiskScoreRepository::class);
        $scores->expects(self::exactly(2))->method('findLatestByStudent')->with($student)->willReturn($existingScore);
        $students = $this->createMock(StudentRepository::class);
        $rules = $this->createMock(RiskRuleRepository::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::exactly(4))->method('persist')->willReturnCallback(
            static function (object $entity): void {
                self::assertTrue($entity instanceof RiskScore || $entity instanceof RiskSnapshot);
            },
        );
        $entityManager->expects(self::exactly(2))->method('flush');
        $entityManager->expects(self::exactly(2))
            ->method('wrapInTransaction')
            ->willReturnCallback(static function (callable $callback) use ($entityManager): mixed {
                $result = $callback($entityManager);
                $entityManager->flush();

                return $result;
            });
        $notifications = $this->createMock(NotificationService::class);
        $notifications->expects(self::never())->method('riskAlert');

        $calculator = new RiskCalculator($entityManager, $students, $subjects, $scores, $rules, $notifications);
        $firstResult = $calculator->calculateForStudent($student);
        $secondResult = $calculator->calculateForStudent($student);

        self::assertSame($existingScore, $firstResult);
        self::assertSame($existingScore, $secondResult);
        self::assertSame(0, $existingScore->getScore());
        self::assertSame('Low', $existingScore->getRiskLevel());
    }

    public function testConfiguredWeightsAreUsedAndSavedInAnImmutableSnapshot(): void
    {
        $student = new Student();
        $subject = (new PfeSubject())->setStudent($student)->setStatus('In Progress');
        $subject->addMilestone((new Milestone())
            ->setStatus(MilestoneStatus::OVERDUE)
            ->setDueDate(new \DateTimeImmutable('yesterday')));

        $subjects = $this->createMock(PfeSubjectRepository::class);
        $subjects->method('findActiveForStudent')->willReturn($subject);
        $scores = $this->createMock(RiskScoreRepository::class);
        $scores->method('findLatestByStudent')->willReturn(null);
        $students = $this->createMock(StudentRepository::class);
        $rules = $this->createMock(RiskRuleRepository::class);
        $rules->method('findAll')->willReturn([
            new RiskRule('milestone_delays', 'Retards', 100, 'Retards'),
            new RiskRule('inactivity', 'Inactivité', 1, 'Inactivité'),
            new RiskRule('rejected_milestones', 'Rejets', 1, 'Rejets'),
            new RiskRule('deliverable_gaps', 'Manques', 1, 'Manques'),
            new RiskRule('unanswered_comments', 'Commentaires', 1, 'Commentaires'),
        ]);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $snapshots = [];
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use (&$snapshots): void {
            if ($entity instanceof RiskScore) {
                (new \ReflectionProperty(RiskScore::class, 'id'))->setValue($entity, 7);
            } elseif ($entity instanceof RiskSnapshot) {
                $snapshots[] = $entity;
            }
        });
        $entityManager->method('wrapInTransaction')->willReturnCallback(
            static function (callable $callback) use ($entityManager): mixed {
                $result = $callback($entityManager);
                $entityManager->flush();

                return $result;
            },
        );
        $notifications = $this->createMock(NotificationService::class);
        $notifications->expects(self::once())->method('riskAlert')->with($student, 98, 'Critical', 7);

        $calculator = new RiskCalculator($entityManager, $students, $subjects, $scores, $rules, $notifications);
        $result = $calculator->calculateForStudent($student);

        self::assertSame(98, $result->getScore());
        self::assertCount(1, $snapshots);
        self::assertSame(98, $snapshots[0]->getScore());
        self::assertSame(100, $snapshots[0]->getRiskFactors()[0]['weight']);
        self::assertFalse(method_exists($snapshots[0], 'setScore'));
    }
}
