<?php

namespace App\Controller;

use App\Entity\AcademicSupervisor;
use App\Form\AcademicSupervisorType;
use App\Repository\AcademicSupervisorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Core\User\PasswordHasherInterface;

#[Route('/admin/academics')]
#[IsGranted('ROLE_ADMIN')]
class AcademicSupervisorController extends AbstractController
{
    #[Route('', name: 'app_academic_index', methods: ['GET'])]
    public function index(AcademicSupervisorRepository $academics): Response
    {
        return $this->render('academic_supervisor/index.html.twig', [
            'academics' => $academics->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'app_academic_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(AcademicSupervisor $academic): Response
    {
        return $this->render('academic_supervisor/show.html.twig', [
            'academic' => $academic,
        ]);
    }

    #[Route('/new', name: 'app_academic_new', methods: ['GET'])]
    public function new(): Response
    {
        $form = $this->createForm(AcademicSupervisorType::class);

        return $this->render('academic_supervisor/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/create', name: 'app_academic_create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em, PasswordHasherInterface $passwordHasher): Response
    {
        $academic = new AcademicSupervisor();
        $form = $this->createForm(AcademicSupervisorType::class, $academic);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $academic->setPassword($passwordHasher->hashPassword($academic, $plainPassword));
            }

            $academic->setRoles(['ROLE_ACADEMIC_SUPERVISOR']);
            $academic->setIsVerified(true);

            $em->persist($academic);
            $em->flush();

            $this->addFlash('success', 'Encadrant académique ajouté avec succès.');
            return $this->redirectToRoute('app_academic_index');
        }

        return $this->render('academic_supervisor/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_academic_edit', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function edit(AcademicSupervisor $academic): Response
    {
        $form = $this->createForm(AcademicSupervisorType::class, $academic);

        return $this->render('academic_supervisor/edit.html.twig', [
            'form' => $form,
            'academic' => $academic,
        ]);
    }

    #[Route('/{id}/update', name: 'app_academic_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function update(Request $request, AcademicSupervisor $academic, EntityManagerInterface $em, PasswordHasherInterface $passwordHasher): Response
    {
        $form = $this->createForm(AcademicSupervisorType::class, $academic);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $academic->setPassword($passwordHasher->hashPassword($academic, $plainPassword));
            }

            $em->flush();

            $this->addFlash('success', 'Encadrant académique modifié avec succès.');
            return $this->redirectToRoute('app_academic_show', ['id' => $academic->getId()]);
        }

        return $this->render('academic_supervisor/edit.html.twig', [
            'form' => $form,
            'academic' => $academic,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_academic_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, AcademicSupervisor $academic, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_academic_index');
        }

        $em->remove($academic);
        $em->flush();

        $this->addFlash('success', 'Encadrant académique supprimé avec succès.');
        return $this->redirectToRoute('app_academic_index');
    }
}
