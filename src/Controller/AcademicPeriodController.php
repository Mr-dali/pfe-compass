<?php

namespace App\Controller;

use App\Entity\AcademicPeriod;
use App\Form\AcademicPeriodType;
use App\Repository\AcademicPeriodRepository;
use App\Repository\InternshipRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/academic-periods')]
#[IsGranted('ROLE_ADMINISTRATION')]
class AcademicPeriodController extends AbstractController
{
    #[Route('', name: 'app_academic_period_index', methods: ['GET'])]
    public function index(AcademicPeriodRepository $periods): Response
    {
        return $this->render('academic_period/index.html.twig', [
            'periods' => $periods->findBy([], ['startsAt' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_academic_period_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        AcademicPeriodRepository $periods,
        EntityManagerInterface $em
    ): Response {
        $period = new AcademicPeriod();
        $form = $this->createForm(AcademicPeriodType::class, $period);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->deactivateOtherPeriods($period, $periods);
            $em->persist($period);
            $em->flush();

            $this->addFlash('success', 'Période académique créée.');

            return $this->redirectToRoute('app_academic_period_index');
        }

        return $this->render('academic_period/form.html.twig', [
            'form' => $form,
            'period' => $period,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_academic_period_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(
        Request $request,
        AcademicPeriod $period,
        AcademicPeriodRepository $periods,
        EntityManagerInterface $em
    ): Response {
        $form = $this->createForm(AcademicPeriodType::class, $period);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->deactivateOtherPeriods($period, $periods);
            $em->flush();

            $this->addFlash('success', 'Période académique modifiée.');

            return $this->redirectToRoute('app_academic_period_index');
        }

        return $this->render('academic_period/form.html.twig', [
            'form' => $form,
            'period' => $period,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_academic_period_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Request $request,
        AcademicPeriod $period,
        EntityManagerInterface $em,
        InternshipRepository $internships
    ): Response {
        if (!$this->isCsrfTokenValid('delete_period_' . $period->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if ($internships->hasInternshipsForPeriod($period)) {
            $this->addFlash('error', 'Cette période ne peut pas être supprimée car elle est liée à des stages.');

            return $this->redirectToRoute('app_academic_period_index');
        }

        $em->remove($period);
        $em->flush();

        $this->addFlash('success', 'Période académique supprimée.');

        return $this->redirectToRoute('app_academic_period_index');
    }

    private function deactivateOtherPeriods(AcademicPeriod $current, AcademicPeriodRepository $periods): void
    {
        if (!$current->isCurrent()) {
            return;
        }

        foreach ($periods->findBy(['isCurrent' => true]) as $period) {
            if ($period !== $current) {
                $period->setIsCurrent(false);
            }
        }
    }
}
