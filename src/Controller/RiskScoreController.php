<?php

namespace App\Controller;

use App\Entity\AcademicSupervisor;
use App\Entity\RiskScore;
use App\Entity\Student;
use App\Repository\RiskScoreRepository;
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
    public function show(RiskScore $riskScore): Response
    {
        $this->denyAccessUnlessGranted(RiskScoreVoter::VIEW, $riskScore);

        return $this->render('risk_score/show.html.twig', [
            'riskScore' => $riskScore,
        ]);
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
}
