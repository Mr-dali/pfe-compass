<?php

namespace App\Tests\Service;

use App\Entity\Milestone;
use App\Entity\PfeSubject;
use App\Entity\RiskScore;
use App\Entity\Student;
use App\Enum\MilestoneStatus;
use App\Repository\PfeSubjectRepository;
use App\Repository\RiskScoreRepository;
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
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::exactly(2))
            ->method('persist')
            ->with($existingScore)
            ->willReturnCallback(static function (RiskScore $score): void {
                $id = new \ReflectionProperty(RiskScore::class, 'id');
                $id->setValue($score, 42);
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

        $calculator = new RiskCalculator($entityManager, $students, $subjects, $scores, $notifications);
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
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::exactly(2))->method('persist')->with($existingScore);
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

        $calculator = new RiskCalculator($entityManager, $students, $subjects, $scores, $notifications);
        $firstResult = $calculator->calculateForStudent($student);
        $secondResult = $calculator->calculateForStudent($student);

        self::assertSame($existingScore, $firstResult);
        self::assertSame($existingScore, $secondResult);
        self::assertSame(0, $existingScore->getScore());
        self::assertSame('Low', $existingScore->getRiskLevel());
    }
}
