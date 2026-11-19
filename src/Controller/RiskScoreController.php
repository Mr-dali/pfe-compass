<?php

namespace App\Controller;

use App\Entity\RiskScore;
use App\Repository\RiskScoreRepository;
use App\Repository\StudentRepository;
use App\Service\RiskCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;

#[Route('/admin/risk')]
class RiskScoreController extends AbstractController
{
    #[Route(name: 'app_risk_index')]
    public function index(RiskScoreRepository $repo, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $threshold = $request->query->getInt('threshold', 50);
        $riskLevel = $request->query->get('riskLevel');

        if ($riskLevel) {
            $scores = $repo->findByRiskLevel($riskLevel);
        } else {
            $scores = $repo->findAll();
        }

        // Sort by score descending
        usort($scores, function ($a, $b) {
            return $b->getScore() <=> $a->getScore();
        });

        $stats = [
            'total' => $repo->count([]),
            'low' => $repo->count(['riskLevel' => 'Low']),
            'medium' => $repo->count(['riskLevel' => 'Medium']),
            'high' => $repo->count(['riskLevel' => 'High']),
            'critical' => $repo->count(['riskLevel' => 'Critical']),
            'average' => round($repo->getAverageScore(), 1),
            'atRisk' => $repo->countAtRisk(50),
        ];

        return $this->render('risk_score/index.html.twig', [
            'scores' => $scores,
            'stats' => $stats,
            'threshold' => $threshold,
            'riskLevel' => $riskLevel,
        ]);
    }

    #[Route('/{id}', name: 'app_risk_show', requirements: ['id' => '\d+'])]
    public function show(RiskScore $riskScore): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('risk_score/show.html.twig', [
            'riskScore' => $riskScore,
        ]);
    }

    #[Route('/recalculate', name: 'app_risk_recalculate', methods: ['POST'])]
    public function recalculate(RiskCalculator $calculator, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('recalculate', $token)) {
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
        if (!$this->isCsrfTokenValid('calculate', $token)) {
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
