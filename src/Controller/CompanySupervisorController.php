<?php

namespace App\Controller;

use App\Entity\CompanySupervisor;
use App\Form\CompanySupervisorType;
use App\Repository\CompanySupervisorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Core\User\PasswordHasherInterface;

#[Route('/admin/company-supervisors')]
#[IsGranted('ROLE_ADMIN')]
class CompanySupervisorController extends AbstractController
{
    #[Route('', name: 'app_company_supervisor_index', methods: ['GET'])]
    public function index(CompanySupervisorRepository $supervisors): Response
    {
        return $this->render('company_supervisor/index.html.twig', [
            'supervisors' => $supervisors->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'app_company_supervisor_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(CompanySupervisor $supervisor): Response
    {
        return $this->render('company_supervisor/show.html.twig', [
            'supervisor' => $supervisor,
        ]);
    }

    #[Route('/new', name: 'app_company_supervisor_new', methods: ['GET'])]
    public function new(): Response
    {
        $form = $this->createForm(CompanySupervisorType::class);

        return $this->render('company_supervisor/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/create', name: 'app_company_supervisor_create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em, PasswordHasherInterface $passwordHasher): Response
    {
        $supervisor = new CompanySupervisor();
        $form = $this->createForm(CompanySupervisorType::class, $supervisor);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $supervisor->setPassword($passwordHasher->hashPassword($supervisor, $plainPassword));
            }

            $supervisor->setRoles(['ROLE_COMPANY_SUPERVISOR']);
            $supervisor->setIsVerified(true);

            $em->persist($supervisor);
            $em->flush();

            $this->addFlash('success', 'Encadrant entreprise ajouté avec succès.');
            return $this->redirectToRoute('app_company_supervisor_index');
        }

        return $this->render('company_supervisor/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_company_supervisor_edit', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function edit(CompanySupervisor $supervisor): Response
    {
        $form = $this->createForm(CompanySupervisorType::class, $supervisor);

        return $this->render('company_supervisor/edit.html.twig', [
            'form' => $form,
            'supervisor' => $supervisor,
        ]);
    }

    #[Route('/{id}/update', name: 'app_company_supervisor_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function update(Request $request, CompanySupervisor $supervisor, EntityManagerInterface $em, PasswordHasherInterface $passwordHasher): Response
    {
        $form = $this->createForm(CompanySupervisorType::class, $supervisor);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $supervisor->setPassword($passwordHasher->hashPassword($supervisor, $plainPassword));
            }

            $em->flush();

            $this->addFlash('success', 'Encadrant entreprise modifié avec succès.');
            return $this->redirectToRoute('app_company_supervisor_show', ['id' => $supervisor->getId()]);
        }

        return $this->render('company_supervisor/edit.html.twig', [
            'form' => $form,
            'supervisor' => $supervisor,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_company_supervisor_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, CompanySupervisor $supervisor, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_company_supervisor_index');
        }

        $em->remove($supervisor);
        $em->flush();

        $this->addFlash('success', 'Encadrant entreprise supprimé avec succès.');
        return $this->redirectToRoute('app_company_supervisor_index');
    }
}
