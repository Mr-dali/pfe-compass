<?php

namespace App\Service;

use App\Entity\Deliverable;
use App\Entity\Milestone;
use App\Entity\RiskScore;
use App\Entity\RiskSnapshot;
use App\Entity\RiskRule;
use App\Entity\Student;
use App\Enum\DeliverableStatus;
use App\Enum\MilestoneStatus;
use App\Repository\PfeSubjectRepository;
use App\Repository\RiskScoreRepository;
use App\Repository\RiskRuleRepository;
use App\Repository\StudentRepository;
use Doctrine\ORM\EntityManagerInterface;

class RiskCalculator
{
    public function __construct(
        private EntityManagerInterface $em,
        private StudentRepository $studentRepo,
        private PfeSubjectRepository $pfeSubjectRepo,
        private RiskScoreRepository $riskScoreRepo,
        private RiskRuleRepository $riskRuleRepo,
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
            $calculatedAt = new \DateTimeImmutable();
            $riskScore
                ->setStudent($student)
                ->setPfeSubject(null)
                ->setScore(0)
                ->setRiskLevel('Low')
                ->setRiskFactors([])
                ->setLastCalculatedAt($calculatedAt)
                ->setUpdatedAt($calculatedAt);
            $snapshot = new RiskSnapshot($student, null, $riskScore, 0, 'Low', [], $calculatedAt);
            $this->em->wrapInTransaction(function (EntityManagerInterface $entityManager) use ($riskScore, $snapshot): void {
                $entityManager->persist($riskScore);
                $entityManager->persist($snapshot);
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

        $scoresByCode = [
            'milestone_delays' => $delayScore,
            'inactivity' => $inactivityScore,
            'rejected_milestones' => $rejectedScore,
            'deliverable_gaps' => $deliverableGapScore,
            'unanswered_comments' => $commentScore,
        ];
        $rules = $this->riskRules();
        $totalWeight = array_sum(array_map(
            static fn (array $rule): int => $rule['weight'],
            array_filter($rules, static fn (array $rule): bool => $rule['enabled']),
        ));
        $weightedScore = 0;
        foreach ($rules as $code => $rule) {
            if ($rule['enabled']) {
                $weightedScore += ($scoresByCode[$code] ?? 0) * $rule['weight'];
            }
        }
        $totalScore = $totalWeight > 0 ? (int) round($weightedScore / $totalWeight) : 0;
        $totalScore = min(100, max(0, $totalScore));

        // Build risk factors array
        $riskFactors = [];
        $snapshotFactors = [];
        foreach ($rules as $code => $rule) {
            $factorScore = $scoresByCode[$code] ?? 0;
            $snapshotFactors[] = [
                'code' => $code,
                'name' => $rule['label'],
                'score' => $factorScore,
                'weight' => $rule['weight'],
                'enabled' => $rule['enabled'],
                'description' => $rule['description'],
            ];
            if ($rule['enabled'] && $factorScore > 30) {
                $riskFactors[] = [
                    'name' => $rule['label'],
                    'score' => $factorScore,
                    'weight' => $rule['weight'],
                    'description' => $rule['description'],
                ];
            }
        }

        // Determine risk level
        $riskLevel = $this->determineRiskLevel($totalScore);

        // Create or update risk score
        $existing = $latestRiskScore !== null && $latestRiskScore->getPfeSubject() === $pfeSubject
            ? $latestRiskScore
            : null;
        $previousRiskLevel = $existing?->getRiskLevel();
        $riskScore = $existing ?? new RiskScore();
        $calculatedAt = new \DateTimeImmutable();
        $riskScore
            ->setStudent($student)
            ->setPfeSubject($pfeSubject)
            ->setScore($totalScore)
            ->setRiskLevel($riskLevel)
            ->setRiskFactors($riskFactors)
            ->setLastCalculatedAt($calculatedAt)
            ->setUpdatedAt($calculatedAt);
        $snapshot = new RiskSnapshot($student, $pfeSubject, $riskScore, $totalScore, $riskLevel, $snapshotFactors, $calculatedAt);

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
            $snapshot,
        ): void {
            $entityManager->persist($riskScore);
            $entityManager->persist($snapshot);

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
     * @return array<string, array{label: string, weight: int, enabled: bool, description: string}>
     */
    private function riskRules(): array
    {
        $configuredRules = $this->riskRuleRepo->findAll();
        if ($configuredRules === []) {
            return [
                'milestone_delays' => ['label' => 'Retards de jalons', 'weight' => 30, 'enabled' => true, 'description' => 'Plusieurs jalons sont en retard par rapport à leurs dates d’échéance.'],
                'inactivity' => ['label' => 'Périodes d’inactivité', 'weight' => 25, 'enabled' => true, 'description' => 'L’étudiant n’a pas soumis de livrables récemment.'],
                'rejected_milestones' => ['label' => 'Jalons rejetés', 'weight' => 20, 'enabled' => true, 'description' => 'Plusieurs jalons ont été rejetés par les encadrants.'],
                'deliverable_gaps' => ['label' => 'Livrables manquants', 'weight' => 15, 'enabled' => true, 'description' => 'Certains jalons n’ont pas de livrables associés.'],
                'unanswered_comments' => ['label' => 'Commentaires non traités', 'weight' => 10, 'enabled' => true, 'description' => 'Des demandes de correction restent sans nouveau dépôt.'],
            ];
        }

        $rules = [];
        foreach ($configuredRules as $rule) {
            if ($rule instanceof RiskRule) {
                $rules[$rule->getCode()] = [
                    'label' => $rule->getLabel(),
                    'weight' => $rule->getWeight(),
                    'enabled' => $rule->isEnabled(),
                    'description' => $rule->getDescription(),
                ];
            }
        }

        return $rules;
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
