<?php

namespace App\Service;

use App\Entity\Deliverable;
use App\Enum\MilestoneStatus;
use App\Entity\Milestone;
use App\Entity\PfeSubject;
use App\Entity\RiskScore;
use App\Entity\Student;
use App\Repository\DeliverableRepository;
use App\Repository\MilestoneRepository;
use App\Repository\PfeSubjectRepository;
use App\Repository\RiskScoreRepository;
use Doctrine\ORM\EntityManagerInterface;

class RiskCalculator
{
    public function __construct(
        private EntityManagerInterface $em,
        private MilestoneRepository $milestoneRepo,
        private DeliverableRepository $deliverableRepo,
        private PfeSubjectRepository $pfeSubjectRepo,
        private RiskScoreRepository $riskScoreRepo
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
        $pfeSubjects = $this->pfeSubjectRepo->findBy(['student' => $student]);
        if (empty($pfeSubjects)) {
            // No PFE subjects — low risk by default
            $riskScore = new RiskScore();
            $riskScore->setStudent($student);
            $riskScore->setScore(0);
            $riskScore->setRiskLevel('Low');
            $riskScore->setRiskFactors([]);
            $this->em->persist($riskScore);
            $this->em->flush();
            return $riskScore;
        }

        // Aggregate across all PFE subjects for this student
        $allMilestones = [];
        $allDeliverables = [];
        $activePfeSubject = null;
        foreach ($pfeSubjects as $pfe) {
            if ($pfe->getStatus() === 'In Progress' || $pfe->getStatus() === 'Approved') {
                $activePfeSubject = $pfe;
            }
            foreach ($pfe->getMilestones() as $milestone) {
                $allMilestones[] = $milestone;
                foreach ($milestone->getDeliverables() as $deliverable) {
                    $allDeliverables[] = $deliverable;
                }
            }
        }

        // Factor 1: Milestone delays (30%)
        $delayScore = $this->calculateMilestoneDelays($allMilestones);

        // Factor 2: Inactivity periods (25%)
        $inactivityScore = $this->calculateInactivity($allMilestones, $allDeliverables);

        // Factor 3: Rejected milestones (20%)
        $rejectedScore = $this->calculateRejectedMilestones($allMilestones);

        // Factor 4: Deliverable gaps (15%)
        $deliverableGapScore = $this->calculateDeliverableGaps($allMilestones, $allDeliverables);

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
                'description' => 'Le étudiant n\'a pas soumis de livrables récemment.'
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
        $existing = $this->riskScoreRepo->findLatestByStudent($student);
        if ($existing && $existing->getPfeSubject() === $activePfeSubject) {
            $riskScore = $existing;
        } else {
            $riskScore = new RiskScore();
            $riskScore->setStudent($student);
            $riskScore->setPfeSubject($activePfeSubject);
        }
        $riskScore->setScore($totalScore);
        $riskScore->setRiskLevel($riskLevel);
        $riskScore->setRiskFactors($riskFactors);
        $riskScore->setLastCalculatedAt(new \DateTime());
        $riskScore->setUpdatedAt(new \DateTimeImmutable());

        $this->em->persist($riskScore);
        $this->em->flush();

        return $riskScore;
    }

    /**
     * Recalculate risk scores for all students.
     */
    public function recalculateAll(): int
    {
        $students = $this->em->getRepository(\App\Entity\Student::class)->findAll();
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

        $daysSinceLastActivity = (new \DateTime())->diff($latestDate)->days;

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

        $withComments = 0;
        $unanswered = 0;
        foreach ($deliverables as $deliverable) {
            if ($deliverable->getEvaluatorComments() !== null && $deliverable->getEvaluatorComments() !== '') {
                $withComments++;
                // If there are comments but no score, it's unanswered
                if ($deliverable->getScore() === null) {
                    $unanswered++;
                }
            }
        }

        if ($withComments === 0) {
            return 0;
        }

        $ratio = $unanswered / $withComments;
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
