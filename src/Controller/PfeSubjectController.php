<?php

namespace App\Controller;

use App\Entity\PfeSubject;
use App\Form\PfeSubjectType;
use App\Repository\PfeSubjectRepository;
use App\Service\NotificationService;
use App\Service\JournalService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/pfe')]
class PfeSubjectController extends AbstractController
{
    #[Route(name: 'app_pfe_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function index(PfeSubjectRepository $repo): Response
    {
        return $this->render('pfe_subject/index.html.twig', [
            'pfeSubjects' => $repo->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'app_pfe_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function show(PfeSubject $pfeSubject): Response
    {
        return $this->render('pfe_subject/show.html.twig', [
            'pfeSubject' => $pfeSubject,
        ]);
    }

    #[Route('/new', name: 'app_pfe_new', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(): Response
    {
        $form = $this->createForm(PfeSubjectType::class);

        return $this->render('pfe_subject/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/create', name: 'app_pfe_create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request, EntityManagerInterface $em, NotificationService $notifService, JournalService $journal): Response
    {
        $pfeSubject = new PfeSubject();
        $form = $this->createForm(PfeSubjectType::class, $pfeSubject);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $journal->record($pfeSubject, 'Sujet PFE créé', $this->currentUser());
            $em->persist($pfeSubject);
            $em->flush();

            $student = $pfeSubject->getStudent();
            if ($student) {
                $notifService->pfeAssigned($student, $pfeSubject->getTitle(), $pfeSubject->getId());
            }

            $this->addFlash('success', 'Sujet PFE ajouté avec succès.');
            return $this->redirectToRoute('app_pfe_index');
        }

        return $this->render('pfe_subject/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_pfe_edit', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(PfeSubject $pfeSubject): Response
    {
        $form = $this->createForm(PfeSubjectType::class, $pfeSubject);

        return $this->render('pfe_subject/edit.html.twig', [
            'form' => $form,
            'pfeSubject' => $pfeSubject,
        ]);
    }

    #[Route('/{id}/update', name: 'app_pfe_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(Request $request, PfeSubject $pfeSubject, EntityManagerInterface $em, NotificationService $notifService, JournalService $journal): Response
    {
        $form = $this->createForm(PfeSubjectType::class, $pfeSubject);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $oldStatus = $pfeSubject->getStatus();
            $pfeSubject->setUpdatedAt(new \DateTimeImmutable());
            if ($oldStatus !== $pfeSubject->getStatus()) {
                $journal->record($pfeSubject, 'Statut PFE modifié', $this->currentUser(), $oldStatus.' → '.$pfeSubject->getStatus());
            }
            $em->flush();

            $student = $pfeSubject->getStudent();
            if ($student && $oldStatus !== $pfeSubject->getStatus()) {
                $notifService->pfeStatusChanged($student, $pfeSubject->getTitle(), $pfeSubject->getStatus(), $pfeSubject->getId());
            }

            $this->addFlash('success', 'Sujet PFE modifié avec succès.');
            return $this->redirectToRoute('app_pfe_show', ['id' => $pfeSubject->getId()]);
        }

        return $this->render('pfe_subject/edit.html.twig', [
            'form' => $form,
            'pfeSubject' => $pfeSubject,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_pfe_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, PfeSubject $pfeSubject, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_pfe_index');
        }

        $em->remove($pfeSubject);
        $em->flush();

        $this->addFlash('success', 'Sujet PFE supprimé avec succès.');
        return $this->redirectToRoute('app_pfe_index');
    }

    #[Route('/my-pfes', name: 'app_pfe_my', methods: ['GET'])]
    public function myPfes(PfeSubjectRepository $repo): Response
    {
        $user = $this->getUser();
        $pfeSubjects = [];

        if ($user instanceof \App\Entity\Student) {
            $pfeSubjects = $repo->findBy(['student' => $user], ['id' => 'DESC']);
        } elseif ($user instanceof \App\Entity\AcademicSupervisor) {
            $pfeSubjects = $repo->findBy(['academicSupervisor' => $user], ['id' => 'DESC']);
        } elseif ($user instanceof \App\Entity\CompanySupervisor) {
            $pfeSubjects = $repo->findBy(['companySupervisor' => $user], ['id' => 'DESC']);
        }

        return $this->render('pfe_subject/my_pfes.html.twig', [
            'pfeSubjects' => $pfeSubjects,
        ]);
    }

    #[Route('/my-pfe/{id}', name: 'app_pfe_my_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function myPfeShow(PfeSubject $pfeSubject): Response
    {
        $user = $this->getUser();

        // Check access: student sees their own, academic sees their assigned, company supervisor sees their assigned
        $hasAccess = false;
        if ($user instanceof \App\Entity\Student && $pfeSubject->getStudent() === $user) {
            $hasAccess = true;
        }
        if ($user instanceof \App\Entity\AcademicSupervisor && $pfeSubject->getAcademicSupervisor() === $user) {
            $hasAccess = true;
        }
        if ($user instanceof \App\Entity\CompanySupervisor && $pfeSubject->getCompanySupervisor() === $user) {
            $hasAccess = true;
        }

        if (!$hasAccess) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à ce sujet PFE.');
        }

        return $this->render('pfe_subject/my_pfe_show.html.twig', [
            'pfeSubject' => $pfeSubject,
        ]);
    }

    private function currentUser(): \App\Entity\User
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
