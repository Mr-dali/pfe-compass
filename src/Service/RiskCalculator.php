<?php

namespace App\Service;

use App\Entity\Deliverable;
use App\Entity\Milestone;
use App\Entity\RiskScore;
use App\Entity\Student;
use App\Enum\DeliverableStatus;
use App\Enum\MilestoneStatus;
use App\Repository\PfeSubjectRepository;
use App\Repository\RiskScoreRepository;
use App\Repository\StudentRepository;
use Doctrine\ORM\EntityManagerInterface;

class RiskCalculator
{
    public function __construct(
        private EntityManagerInterface $em,
        private StudentRepository $studentRepo,
        private PfeSubjectRepository $pfeSubjectRepo,
        private RiskScoreRepository $riskScoreRepo,
        private NotificationService $notificationService,
    ) {
    }

    /**
     * Calculate risk score for a single student based on weighted rules.
     *
     * Weights:
     * - Milestone delays: 30%
     * - Inactivity periods: 25%
     * - Rejected milestones: 20%
     * - Deliverable gaps: 15%
     * - Unanswered comments: 10%
     */
    public function calculateForStudent(Student $student): RiskScore
    {
        $pfeSubject = $this->pfeSubjectRepo->findActiveForStudent($student);
        $latestRiskScore = $this->riskScoreRepo->findLatestByStudent($student);

        if ($pfeSubject === null) {
            $riskScore = $latestRiskScore !== null && $latestRiskScore->getPfeSubject() === null
                ? $latestRiskScore
                : new RiskScore();
            $riskScore
                ->setStudent($student)
                ->setPfeSubject(null)
                ->setScore(0)
                ->setRiskLevel('Low')
                ->setRiskFactors([]);
            $this->em->wrapInTransaction(function (EntityManagerInterface $entityManager) use ($riskScore): void {
                $entityManager->persist($riskScore);
            });

            return $riskScore;
        }

        $milestones = $pfeSubject->getMilestones()->toArray();
        $allDeliverables = [];
        foreach ($milestones as $milestone) {
            foreach ($milestone->getDeliverables() as $deliverable) {
                $allDeliverables[] = $deliverable;
            }
        }

        // Factor 1: Milestone delays (30%)
        $delayScore = $this->calculateMilestoneDelays($milestones);

        // Factor 2: Inactivity periods (25%)
        $inactivityScore = $this->calculateInactivity($milestones, $allDeliverables);

        // Factor 3: Rejected milestones (20%)
        $rejectedScore = $this->calculateRejectedMilestones($milestones);

        // Factor 4: Deliverable gaps (15%)
        $deliverableGapScore = $this->calculateDeliverableGaps($milestones, $allDeliverables);

        // Factor 5: Unanswered comments (10%)
        $commentScore = $this->calculateUnansweredComments($allDeliverables);

        // Weighted total
        $totalScore = (int) round(
            $delayScore * 0.30 +
            $inactivityScore * 0.25 +
            $rejectedScore * 0.20 +
            $deliverableGapScore * 0.15 +
            $commentScore * 0.10
        );
        $totalScore = min(100, max(0, $totalScore));

        // Build risk factors array
        $riskFactors = [];
        if ($delayScore > 30) {
            $riskFactors[] = [
                'name' => 'Retards de jalons',
                'score' => $delayScore,
                'weight' => 30,
                'description' => 'Plusieurs jalons sont en retard par rapport à leurs dates d\'échéance.'
            ];
        }
        if ($inactivityScore > 30) {
            $riskFactors[] = [
                'name' => 'Périodes d\'inactivité',
                'score' => $inactivityScore,
                'weight' => 25,
                'description' => 'L’étudiant n’a pas soumis de livrables récemment.'
            ];
        }
        if ($rejectedScore > 30) {
            $riskFactors[] = [
                'name' => 'Jalons rejetés',
                'score' => $rejectedScore,
                'weight' => 20,
                'description' => 'Plusieurs jalons ont été rejetés par les encadrants.'
            ];
        }
        if ($deliverableGapScore > 30) {
            $riskFactors[] = [
                'name' => 'Livrables manquants',
                'score' => $deliverableGapScore,
                'weight' => 15,
                'description' => 'Certains jalons n\'ont pas de livrables associés.'
            ];
        }
        if ($commentScore > 30) {
            $riskFactors[] = [
                'name' => 'Commentaires non traités',
                'score' => $commentScore,
                'weight' => 10,
                'description' => 'Des commentaires d\'évaluation restent sans réponse.'
            ];
        }

        // Determine risk level
        $riskLevel = $this->determineRiskLevel($totalScore);

        // Create or update risk score
        $existing = $latestRiskScore !== null && $latestRiskScore->getPfeSubject() === $pfeSubject
            ? $latestRiskScore
            : null;
        $previousRiskLevel = $existing?->getRiskLevel();
        $riskScore = $existing ?? new RiskScore();
        $riskScore
            ->setStudent($student)
            ->setPfeSubject($pfeSubject)
            ->setScore($totalScore)
            ->setRiskLevel($riskLevel)
            ->setRiskFactors($riskFactors)
            ->setLastCalculatedAt(new \DateTimeImmutable())
            ->setUpdatedAt(new \DateTimeImmutable());

        $shouldNotify = (
            !in_array($previousRiskLevel, ['High', 'Critical'], true)
            && in_array($riskLevel, ['High', 'Critical'], true)
        );

        $this->em->wrapInTransaction(function (EntityManagerInterface $entityManager) use (
            $riskScore,
            $shouldNotify,
            $student,
            $totalScore,
            $riskLevel,
        ): void {
            $entityManager->persist($riskScore);

            if ($shouldNotify) {
                $entityManager->flush();
                $riskScoreId = $riskScore->getId();
                if ($riskScoreId === null) {
                    throw new \LogicException('Persisted risk score has no database identifier.');
                }

                $this->notificationService->riskAlert($student, $totalScore, $riskLevel, $riskScoreId);
            }
        });

        return $riskScore;
    }

    /**
     * Recalculate risk scores for all students.
     */
    public function recalculateAll(): int
    {
        $students = $this->studentRepo->findAll();
        $count = 0;
        foreach ($students as $student) {
            $this->calculateForStudent($student);
            $count++;
        }
        return $count;
    }

    /**
     * Calculate milestone delay factor (0-100).
     */
    private function calculateMilestoneDelays(array $milestones): int
    {
        if (empty($milestones)) {
            return 50; // No milestones = medium risk
        }

        $overdueCount = 0;
        $totalWeight = 0;
        $overdueWeight = 0;

        foreach ($milestones as $milestone) {
            if ($milestone->getStatus() !== MilestoneStatus::VALIDATED) {
                $weight = $milestone->getWeight() ?? 1;
                $totalWeight += $weight;
                if ($milestone->isOverdue()) {
                    $overdueCount++;
                    $overdueWeight += $weight;
                }
            }
        }

        if ($totalWeight === 0) {
            return 0;
        }

        // Score based on overdue weight ratio and number of overdue
        $ratio = $overdueWeight / $totalWeight;
        $score = (int) round($ratio * 100);

        // Boost if many milestones are overdue
        if ($overdueCount >= 3) {
            $score = min(100, $score + 20);
        }

        return $score;
    }

    /**
     * Calculate inactivity factor (0-100).
     */
    private function calculateInactivity(array $milestones, array $deliverables): int
    {
        if (empty($deliverables)) {
            // Check if any milestones exist — if so, no deliverables = high inactivity
            if (!empty($milestones)) {
                return 70;
            }
            return 50;
        }

        // Find the most recent deliverable submission
        $latestDate = null;
        foreach ($deliverables as $deliverable) {
            if ($latestDate === null || $deliverable->getSubmittedAt() > $latestDate) {
                $latestDate = $deliverable->getSubmittedAt();
            }
        }

        if ($latestDate === null) {
            return 60;
        }

        $daysSinceLastActivity = max(
            0,
            (int) $latestDate->diff(new \DateTimeImmutable())->format('%r%a'),
        );

        if ($daysSinceLastActivity <= 7) {
            return 10; // Active
        } elseif ($daysSinceLastActivity <= 14) {
            return 30; // Slightly inactive
        } elseif ($daysSinceLastActivity <= 30) {
            return 60; // Inactive
        } elseif ($daysSinceLastActivity <= 60) {
            return 80; // Very inactive
        } else {
            return 100; // Critically inactive
        }
    }

    /**
     * Calculate rejected milestones factor (0-100).
     */
    private function calculateRejectedMilestones(array $milestones): int
    {
        if (empty($milestones)) {
            return 0;
        }

        $rejectedCount = 0;
        foreach ($milestones as $milestone) {
            if ($milestone->getStatus() === MilestoneStatus::REVISION_REQUESTED) {
                $rejectedCount++;
            }
        }

        $ratio = $rejectedCount / count($milestones);
        $score = (int) round($ratio * 100);

        // Boost if multiple rejections
        if ($rejectedCount >= 2) {
            $score = min(100, $score + 15);
        }

        return $score;
    }

    /**
     * Calculate deliverable gaps factor (0-100).
     */
    private function calculateDeliverableGaps(array $milestones, array $deliverables): int
    {
        if (empty($milestones)) {
            return 50;
        }

        $milestonesWithoutDeliverables = 0;
        foreach ($milestones as $milestone) {
            if ($milestone->getStatus() !== MilestoneStatus::VALIDATED && $milestone->getDeliverables()->count() === 0) {
                $milestonesWithoutDeliverables++;
            }
        }

        $totalActive = 0;
        foreach ($milestones as $milestone) {
            if ($milestone->getStatus() !== MilestoneStatus::VALIDATED) {
                $totalActive++;
            }
        }

        if ($totalActive === 0) {
            return 0; // All completed
        }

        $ratio = $milestonesWithoutDeliverables / $totalActive;
        return (int) round($ratio * 100);
    }

    /**
     * Calculate unanswered comments factor (0-100).
     */
    private function calculateUnansweredComments(array $deliverables): int
    {
        if (empty($deliverables)) {
            return 0;
        }

        $unanswered = 0;
        foreach ($deliverables as $deliverable) {
            if (
                $deliverable->getStatus() !== DeliverableStatus::REVISION_REQUESTED
                || trim((string) $deliverable->getEvaluatorComments()) === ''
            ) {
                continue;
            }

            $wasResubmitted = false;
            foreach ($deliverables as $candidate) {
                if (
                    $candidate->getMilestone() === $deliverable->getMilestone()
                    && $candidate->getVersion() > $deliverable->getVersion()
                    && $deliverable->getEvaluatedAt() !== null
                    && $candidate->getSubmittedAt() > $deliverable->getEvaluatedAt()
                ) {
                    $wasResubmitted = true;
                    break;
                }
            }

            if (!$wasResubmitted) {
                $unanswered++;
            }
        }

        if ($unanswered === 0) {
            return 0;
        }

        $correctionRequests = count(array_filter(
            $deliverables,
            static fn (Deliverable $deliverable): bool => $deliverable->getStatus() === DeliverableStatus::REVISION_REQUESTED
                && trim((string) $deliverable->getEvaluatorComments()) !== '',
        ));
        $ratio = $unanswered / $correctionRequests;
        return (int) round($ratio * 100);
    }

    /**
     * Determine risk level from score.
     */
    private function determineRiskLevel(int $score): string
    {
        if ($score <= 25) {
            return 'Low';
        } elseif ($score <= 50) {
            return 'Medium';
        } elseif ($score <= 75) {
            return 'High';
        } else {
            return 'Critical';
        }
    }
}
