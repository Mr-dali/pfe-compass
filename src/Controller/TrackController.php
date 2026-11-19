<?php

namespace App\Controller;

use App\Entity\Track;
use App\Form\TrackType;
use App\Repository\TrackRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/tracks')]
#[IsGranted('ROLE_ADMIN')]
class TrackController extends AbstractController
{
    #[Route('', name: 'app_track_index', methods: ['GET'])]
    public function index(TrackRepository $tracks): Response
    {
        return $this->render('track/index.html.twig', [
            'tracks' => $tracks->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_track_new', methods: ['GET'])]
    public function new(): Response
    {
        $form = $this->createForm(TrackType::class);

        return $this->render('track/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/create', name: 'app_track_create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        $track = new Track();
        $form = $this->createForm(TrackType::class, $track);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($track);
            $em->flush();

            $this->addFlash('success', 'Filière ajoutée avec succès.');
            return $this->redirectToRoute('app_track_index');
        }

        return $this->render('track/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_track_edit', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function edit(Track $track): Response
    {
        $form = $this->createForm(TrackType::class, $track);

        return $this->render('track/edit.html.twig', [
            'form' => $form,
            'track' => $track,
        ]);
    }

    #[Route('/{id}/update', name: 'app_track_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function update(Request $request, Track $track, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(TrackType::class, $track);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Filière modifiée avec succès.');
            return $this->redirectToRoute('app_track_show', ['id' => $track->getId()]);
        }

        return $this->render('track/edit.html.twig', [
            'form' => $form,
            'track' => $track,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_track_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Track $track, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_track_index');
        }

        $em->remove($track);
        $em->flush();

        $this->addFlash('success', 'Filière supprimée avec succès.');
        return $this->redirectToRoute('app_track_index');
    }

    #[Route('/{id}', name: 'app_track_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Track $track): Response
    {
        return $this->render('track/show.html.twig', [
            'track' => $track,
        ]);
    }
}
