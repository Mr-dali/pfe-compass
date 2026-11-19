<?php

namespace App\Controller;

use App\Entity\Deliverable;
use App\Entity\Milestone;
use App\Form\DeliverableType;
use App\Form\MilestoneType;
use App\Repository\MilestoneRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManager;

#[Route('/milestones')]
class MilestoneController extends AbstractController
{
    #[Route('/admin', name: 'app_milestone_index')]
    public function index(MilestoneRepository $repository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('milestone/index.html.twig', [
            'milestones' => $repository->findAll(),
        ]);
    }

    #[Route('/admin/{id}', name: 'app_milestone_show', requirements: ['id' => '\d+'])]
    public function show(Milestone $milestone): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('milestone/show.html.twig', [
            'milestone' => $milestone,
        ]);
    }

    #[Route('/admin/new', name: 'app_milestone_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $milestone = new Milestone();
        $form = $this->createForm(MilestoneType::class, $milestone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $milestone->setUpdatedAt(new \DateTimeImmutable());
            $em->persist($milestone);
            $em->flush();

            $this->addFlash('success', 'Jalon créé avec succès.');
            return $this->redirectToRoute('app_milestone_index');
        }

        return $this->render('milestone/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/admin/{id}/edit', name: 'app_milestone_edit', requirements: ['id' => '\d+'])]
    public function edit(Milestone $milestone, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $form = $this->createForm(MilestoneType::class, $milestone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $milestone->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Jalon modifié avec succès.');
            return $this->redirectToRoute('app_milestone_show', ['id' => $milestone->getId()]);
        }

        return $this->render('milestone/edit.html.twig', [
            'milestone' => $milestone,
            'form' => $form,
        ]);
    }

    #[Route('/admin/{id}/delete', name: 'app_milestone_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Milestone $milestone, Request $request, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $token = $request->request->get('_token');
        if (!$csrfTokenManager->isTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_milestone_index');
        }

        $em->remove($milestone);
        $em->flush();

        $this->addFlash('success', 'Jalon supprimé avec succès.');
        return $this->redirectToRoute('app_milestone_index');
    }

    // Deliverable actions

    #[Route('/admin/{milestoneId}/deliverable/new', name: 'app_deliverable_new', requirements: ['milestoneId' => '\d+'])]
    public function newDeliverable(Milestone $milestone, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $deliverable = new Deliverable();
        $deliverable->setMilestone($milestone);
        $form = $this->createForm(DeliverableType::class, $deliverable);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('file')->getData();
            if ($file) {
                $fileName = uniqid() . '.' . $file->guessExtension();
                try {
                    $file->move(
                        $this->getParameter('kernel.project_dir') . '/public/uploads/deliverables',
                        $fileName
                    );
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors du téléchargement du fichier.');
                    return $this->render('deliverable/new.html.twig', [
                        'milestone' => $milestone,
                        'form' => $form,
                    ]);
                }
                $deliverable->setFilePath('uploads/deliverables/' . $fileName);
                $deliverable->setFileName($file->getClientOriginalName());
            }

            $em->persist($deliverable);
            $em->flush();

            $this->addFlash('success', 'Livrable ajouté avec succès.');
            return $this->redirectToRoute('app_milestone_show', ['id' => $milestone->getId()]);
        }

        return $this->render('deliverable/new.html.twig', [
            'milestone' => $milestone,
            'form' => $form,
        ]);
    }

    #[Route('/admin/deliverable/{id}/edit', name: 'app_deliverable_edit', requirements: ['id' => '\d+'])]
    public function editDeliverable(Deliverable $deliverable, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $form = $this->createForm(DeliverableType::class, $deliverable);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('file')->getData();
            if ($file) {
                // Remove old file
                $oldPath = $this->getParameter('kernel.project_dir') . '/' . $deliverable->getFilePath();
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }

                $fileName = uniqid() . '.' . $file->guessExtension();
                try {
                    $file->move(
                        $this->getParameter('kernel.project_dir') . '/public/uploads/deliverables',
                        $fileName
                    );
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors du téléchargement du fichier.');
                    return $this->render('deliverable/edit.html.twig', [
                        'deliverable' => $deliverable,
                        'form' => $form,
                    ]);
                }
                $deliverable->setFilePath('uploads/deliverables/' . $fileName);
                $deliverable->setFileName($file->getClientOriginalName());
            }

            if ($deliverable->getScore() !== null || $deliverable->getEvaluatorComments() !== null) {
                $deliverable->setEvaluatedAt(new \DateTimeImmutable());
            }

            $em->flush();

            $this->addFlash('success', 'Livrable modifié avec succès.');
            return $this->redirectToRoute('app_milestone_show', ['id' => $deliverable->getMilestone()->getId()]);
        }

        return $this->render('deliverable/edit.html.twig', [
            'deliverable' => $deliverable,
            'form' => $form,
        ]);
    }

    #[Route('/admin/deliverable/{id}/delete', name: 'app_deliverable_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function deleteDeliverable(Deliverable $deliverable, Request $request, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $token = $request->request->get('_token');
        if (!$csrfTokenManager->isTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_milestone_index');
        }

        // Remove file
        $filePath = $this->getParameter('kernel.project_dir') . '/' . $deliverable->getFilePath();
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $milestoneId = $deliverable->getMilestone()->getId();
        $em->remove($deliverable);
        $em->flush();

        $this->addFlash('success', 'Livrable supprimé avec succès.');
        return $this->redirectToRoute('app_milestone_show', ['id' => $milestoneId]);
    }

    // Student-facing milestone view

    #[Route('/my-milestones', name: 'app_milestone_my')]
    public function myMilestones(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_STUDENT');

        /** @var \App\Entity\Student $student */
        $student = $this->getUser();
        $pfeSubjects = $student->getPfeSubjects();

        $milestones = [];
        foreach ($pfeSubjects as $pfe) {
            foreach ($pfe->getMilestones() as $m) {
                $milestones[] = $m;
            }
        }

        return $this->render('milestone/my_milestones.html.twig', [
            'milestones' => $milestones,
        ]);
    }

    // Supervisor evaluation view

    #[Route('/supervisor/milestones', name: 'app_milestone_supervisor')]
    public function supervisorMilestones(): Response
    {
        $this->denyAccessUnlessGranted(['ROLE_ACADEMIC_SUPERVISOR', 'ROLE_COMPANY_SUPERVISOR']);

        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        $milestones = [];
        if ($user instanceof \App\Entity\AcademicSupervisor) {
            foreach ($user->getPfeSubjects() as $pfe) {
                foreach ($pfe->getMilestones() as $m) {
                    $milestones[] = $m;
                }
            }
        } elseif ($user instanceof \App\Entity\CompanySupervisor) {
            foreach ($user->getCompany()->getOffers() as $offer) {
                // Company supervisors see milestones for their company's PFEs
            }
            foreach ($user->getPfeSubjects() as $pfe) {
                foreach ($pfe->getMilestones() as $m) {
                    $milestones[] = $m;
                }
            }
        }

        return $this->render('milestone/supervisor_milestones.html.twig', [
            'milestones' => $milestones,
        ]);
    }
}
