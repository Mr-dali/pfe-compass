<?php

namespace App\Controller;

use App\Entity\AcademicSupervisor;
use App\Entity\RiskScore;
use App\Entity\RiskRule;
use App\Entity\Student;
use App\Repository\RiskScoreRepository;
use App\Repository\RiskRuleRepository;
use App\Repository\RiskSnapshotRepository;
use App\Repository\StudentRepository;
use App\Security\RiskScoreVoter;
use App\Service\RiskCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/risks')]
class RiskScoreController extends AbstractController
{
    #[Route(name: 'app_risk_index')]
    public function index(RiskScoreRepository $repo, Request $request): Response
    {
        $user = $this->getUser();
        $canManage = $this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_ADMINISTRATION');

        if (!$canManage && !($user instanceof Student) && !($user instanceof AcademicSupervisor)) {
            throw $this->createAccessDeniedException();
        }

        $threshold = $request->query->getInt('threshold', 0);
        if (!in_array($threshold, [0, 25, 50, 75], true)) {
            $threshold = 0;
        }
        $riskLevel = $request->query->get('riskLevel');
        if (!is_string($riskLevel) || !in_array($riskLevel, ['Low', 'Medium', 'High', 'Critical'], true)) {
            $riskLevel = null;
        }

        if ($canManage) {
            $scores = $repo->findWithFilters($threshold, $riskLevel);
        } elseif ($user instanceof Student) {
            $scores = $repo->findByStudent($user, $threshold, $riskLevel);
        } else {
            $scores = $repo->findByAcademicSupervisor($user, $threshold, $riskLevel);
        }

        $stats = $canManage ? [
            'total' => $repo->count([]),
            'low' => $repo->count(['riskLevel' => 'Low']),
            'medium' => $repo->count(['riskLevel' => 'Medium']),
            'high' => $repo->count(['riskLevel' => 'High']),
            'critical' => $repo->count(['riskLevel' => 'Critical']),
            'average' => round($repo->getAverageScore(), 1),
            'atRisk' => $repo->countAtRisk($threshold > 0 ? $threshold : 50),
        ] : null;

        return $this->render('risk_score/index.html.twig', [
            'scores' => $scores,
            'stats' => $stats,
            'threshold' => $threshold,
            'riskLevel' => $riskLevel,
            'canManage' => $canManage,
        ]);
    }

    #[Route('/{id}', name: 'app_risk_show', requirements: ['id' => '\d+'])]
    public function show(RiskScore $riskScore, RiskSnapshotRepository $snapshots): Response
    {
        $this->denyAccessUnlessGranted(RiskScoreVoter::VIEW, $riskScore);

        return $this->render('risk_score/show.html.twig', [
            'riskScore' => $riskScore,
            'snapshots' => $snapshots->findByRiskScoreNewestFirst($riskScore),
        ]);
    }

    #[Route('/rules', name: 'app_risk_rules', methods: ['GET'])]
    public function rules(RiskRuleRepository $repo): Response
    {
        $this->denyUnlessRiskManager();

        return $this->render('risk_score/rules.html.twig', ['rules' => $repo->findBy([], ['id' => 'ASC'])]);
    }

    #[Route('/rules/{id}', name: 'app_risk_rule_update', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function updateRule(int $id, Request $request, RiskRuleRepository $repo, \Doctrine\ORM\EntityManagerInterface $em): Response
    {
        $this->denyUnlessRiskManager();
        $rule = $repo->find($id);
        if (!$rule instanceof RiskRule) {
            throw $this->createNotFoundException();
        }

        $token = $request->request->get('_token');
        $weightValue = $request->request->get('weight');
        $weight = is_string($weightValue) && ctype_digit($weightValue) ? (int) $weightValue : -1;
        if (!is_string($token) || !$this->isCsrfTokenValid('risk_rule_' . $id, $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
        } elseif ($weight < 0 || $weight > 100) {
            $this->addFlash('error', 'Le poids doit être compris entre 0 et 100.');
        } else {
            $enabled = $request->request->get('enabled') === '1';
            $hasPositiveEnabledWeight = false;
            foreach ($repo->findAll() as $candidate) {
                $candidateEnabled = $candidate === $rule ? $enabled : $candidate->isEnabled();
                $candidateWeight = $candidate === $rule ? $weight : $candidate->getWeight();
                $hasPositiveEnabledWeight = $hasPositiveEnabledWeight || ($candidateEnabled && $candidateWeight > 0);
            }

            if (!$hasPositiveEnabledWeight) {
                $this->addFlash('error', 'Au moins une règle active doit conserver un poids supérieur à zéro.');
            } else {
                $rule->setWeight($weight)->setEnabled($enabled);
                $em->flush();
                $this->addFlash('success', 'La règle de risque a été mise à jour.');
            }
        }

        return $this->redirectToRoute('app_risk_rules');
    }

    #[Route('/recalculate', name: 'app_risk_recalculate', methods: ['POST'])]
    public function recalculate(RiskCalculator $calculator, Request $request): Response
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_ADMINISTRATION')) {
            throw $this->createAccessDeniedException();
        }

        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid('recalculate', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_risk_index');
        }

        $count = $calculator->recalculateAll();

        $this->addFlash('success', "Score de risque recalculé pour {$count} étudiants.");

        return $this->redirectToRoute('app_risk_index');
    }

    #[Route('/student/{id}/calculate', name: 'app_risk_calculate_student', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function calculateStudent(int $id, RiskCalculator $calculator, StudentRepository $studentRepo, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid('calculate', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_risk_index');
        }

        $student = $studentRepo->find($id);
        if (!$student) {
            $this->addFlash('error', 'Étudiant non trouvé.');
            return $this->redirectToRoute('app_risk_index');
        }

        $calculator->calculateForStudent($student);

        $this->addFlash('success', "Score de risque calculé pour {$student->getFullName()}.");

        return $this->redirectToRoute('app_risk_index');
    }

    private function denyUnlessRiskManager(): void
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_ADMINISTRATION')) {
            throw $this->createAccessDeniedException();
        }
    }
}
