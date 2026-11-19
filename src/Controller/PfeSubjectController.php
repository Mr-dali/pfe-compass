<?php

namespace App\Controller;

use App\Entity\PfeSubject;
use App\Form\PfeSubjectType;
use App\Repository\PfeSubjectRepository;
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
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        $pfeSubject = new PfeSubject();
        $form = $this->createForm(PfeSubjectType::class, $pfeSubject);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($pfeSubject);
            $em->flush();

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
    public function update(Request $request, PfeSubject $pfeSubject, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(PfeSubjectType::class, $pfeSubject);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $pfeSubject->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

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
}
