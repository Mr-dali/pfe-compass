<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\Offer;
use App\Form\OfferType;
use App\Repository\ApplicationRepository;
use App\Repository\OfferRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/offers')]
class OfferController extends AbstractController
{
    /**
     * Student-facing browse page — view open offers
     */
    #[Route('/browse', name: 'app_offer_browse', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function browse(OfferRepository $offers, ApplicationRepository $applications, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_STUDENT');

        $status = $request->query->get('status', 'Open');
        $search = $request->query->get('search', '');

        $qb = $offers->createQueryBuilder('o')
            ->leftJoin('o.company', 'c')
            ->where('o.status = :status')
            ->setParameter('status', $status)
            ->orderBy('o.createdAt', 'DESC');

        if ($search) {
            $qb->andWhere('o.title LIKE :search OR c.name LIKE :search OR c.sector LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        $student = $this->getUser();
        $appliedOfferIds = [];
        foreach ($applications->findBy(['student' => $student]) as $app) {
            $appliedOfferIds[] = $app->getOffer()->getId();
        }

        return $this->render('offer/browse.html.twig', [
            'offers' => $qb->getQuery()->getResult(),
            'appliedOfferIds' => $appliedOfferIds,
            'status' => $status,
            'search' => $search,
        ]);
    }

    /**
     * Student-facing offer detail page with apply button
     */
    #[Route('/{id}', name: 'app_offer_detail', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_STUDENT')]
    public function detail(Offer $offer, ApplicationRepository $applications): Response
    {
        $this->denyAccessUnlessGranted('ROLE_STUDENT');

        $student = $this->getUser();
        $hasApplied = false;
        foreach ($applications->findBy(['student' => $student, 'offer' => $offer]) as $app) {
            $hasApplied = true;
            break;
        }

        return $this->render('offer/detail.html.twig', [
            'offer' => $offer,
            'hasApplied' => $hasApplied,
        ]);
    }

    /**
     * Student submits an application
     */
    #[Route('/{id}/apply', name: 'app_offer_apply', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_STUDENT')]
    public function apply(Request $request, Offer $offer, EntityManagerInterface $em, ApplicationRepository $applications): Response
    {
        $this->denyAccessUnlessGranted('ROLE_STUDENT');

        $student = $this->getUser();

        // Check if already applied
        foreach ($applications->findBy(['student' => $student, 'offer' => $offer]) as $app) {
            $this->addFlash('info', 'Vous avez déjà postulé à cette offre.');
            return $this->redirectToRoute('app_offer_detail', ['id' => $offer->getId()]);
        }

        $motivation = trim($request->request->get('motivation', ''));
        if (!$motivation) {
            $this->addFlash('error', 'La lettre de motivation est obligatoire.');
            return $this->redirectToRoute('app_offer_detail', ['id' => $offer->getId()]);
        }

        $application = new Application();
        $application->setStudent($student);
        $application->setOffer($offer);
        $application->setMotivation($motivation);

        $em->persist($application);
        $em->flush();

        $this->addFlash('success', 'Votre candidature a été envoyée avec succès !');
        return $this->redirectToRoute('app_offer_detail', ['id' => $offer->getId()]);
    }

    /**
     * Admin CRUD routes
     */
    #[Route('/admin', name: 'app_offer_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function index(OfferRepository $offers): Response
    {
        return $this->render('offer/index.html.twig', [
            'offers' => $offers->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/admin/{id}', name: 'app_offer_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function show(Offer $offer): Response
    {
        return $this->render('offer/show.html.twig', [
            'offer' => $offer,
        ]);
    }

    #[Route('/admin/new', name: 'app_offer_new', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(): Response
    {
        $offer = new Offer();
        $form = $this->createForm(OfferType::class, $offer);

        return $this->render('offer/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/admin/create', name: 'app_offer_create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        $offer = new Offer();
        $form = $this->createForm(OfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($offer);
            $em->flush();

            $this->addFlash('success', 'Offre ajoutée avec succès.');
            return $this->redirectToRoute('app_offer_index');
        }

        return $this->render('offer/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/admin/{id}/edit', name: 'app_offer_edit', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Offer $offer): Response
    {
        $form = $this->createForm(OfferType::class, $offer);

        return $this->render('offer/edit.html.twig', [
            'form' => $form,
            'offer' => $offer,
        ]);
    }

    #[Route('/admin/{id}/update', name: 'app_offer_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(Request $request, Offer $offer, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(OfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $offer->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Offre modifiée avec succès.');
            return $this->redirectToRoute('app_offer_show', ['id' => $offer->getId()]);
        }

        return $this->render('offer/edit.html.twig', [
            'form' => $form,
            'offer' => $offer,
        ]);
    }

    #[Route('/admin/{id}/delete', name: 'app_offer_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Offer $offer, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_offer_index');
        }

        $em->remove($offer);
        $em->flush();

        $this->addFlash('success', 'Offre supprimée avec succès.');
        return $this->redirectToRoute('app_offer_index');
    }
}
