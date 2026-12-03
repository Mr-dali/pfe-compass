<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\CompanySupervisor;
use App\Entity\Offer;
use App\Entity\Student;
use App\Enum\ApplicationStatus;
use App\Enum\OfferStatus;
use App\Form\ApplicationType;
use App\Form\OfferType;
use App\Repository\ApplicationRepository;
use App\Repository\InternshipRepository;
use App\Repository\OfferRepository;
use App\Security\OfferVoter;
use App\Service\SkillCatalogService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/offers')]
class OfferController extends AbstractController
{
    #[Route('/browse', name: 'app_offer_browse', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function browse(
        OfferRepository $offers,
        ApplicationRepository $applications,
        Request $request
    ): Response {
        $student = $this->getUser();
        if (!$student instanceof Student) {
            throw $this->createAccessDeniedException();
        }

        $search = trim((string) $request->query->get('search', ''));

        return $this->render('offer/browse.html.twig', [
            'offers' => $offers->findPublished($search),
            'appliedOfferIds' => $applications->createQueryBuilder('a')
                ->select('IDENTITY(a.offer)')
                ->where('a.student = :student')
                ->setParameter('student', $student)
                ->getQuery()
                ->getSingleColumnResult(),
            'search' => $search,
        ]);
    }

    #[Route('/{id}', name: 'app_offer_detail', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_STUDENT')]
    public function detail(
        Offer $offer,
        ApplicationRepository $applications,
        InternshipRepository $internships
    ): Response {
        $this->denyAccessUnlessGranted(OfferVoter::VIEW, $offer);
        $student = $this->getUser();
        if (!$student instanceof Student) {
            throw $this->createAccessDeniedException();
        }

        $application = new Application();
        $form = $this->createForm(ApplicationType::class, $application, [
            'action' => $this->generateUrl('app_offer_apply', ['id' => $offer->getId()]),
            'method' => 'POST',
        ]);

        return $this->render('offer/detail.html.twig', [
            'offer' => $offer,
            'hasApplied' => $applications->findOneBy(['student' => $student, 'offer' => $offer]) !== null,
            'hasActiveInternship' => $internships->hasActiveForStudent($student),
            'form' => $form,
        ]);
    }

    #[Route('/{id}/apply', name: 'app_offer_apply', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_STUDENT')]
    public function apply(
        Request $request,
        Offer $offer,
        EntityManagerInterface $em,
        ApplicationRepository $applications,
        InternshipRepository $internships
    ): Response {
        $this->denyAccessUnlessGranted(OfferVoter::APPLY, $offer);
        $student = $this->getUser();
        if (!$student instanceof Student) {
            throw $this->createAccessDeniedException();
        }

        if ($internships->hasActiveForStudent($student)) {
            $this->addFlash('error', 'Vous ne pouvez pas candidater tant que vous avez un stage actif.');

            return $this->redirectToRoute('app_offer_detail', ['id' => $offer->getId()]);
        }

        if ($applications->findOneBy(['student' => $student, 'offer' => $offer]) !== null) {
            $this->addFlash('info', 'Vous avez déjà candidaté à cette offre.');

            return $this->redirectToRoute('app_offer_detail', ['id' => $offer->getId()]);
        }

        $application = new Application();
        $form = $this->createForm(ApplicationType::class, $application);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->render('offer/detail.html.twig', [
                'offer' => $offer,
                'hasApplied' => false,
                'hasActiveInternship' => false,
                'form' => $form,
            ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        $application
            ->setStudent($student)
            ->setOffer($offer)
            ->setStatus(ApplicationStatus::SUBMITTED);

        $em->persist($application);
        $em->flush();

        $this->addFlash('success', 'Votre candidature a été envoyée à l’entreprise.');

        return $this->redirectToRoute('app_offer_detail', ['id' => $offer->getId()]);
    }

    #[Route('/manage', name: 'app_offer_index', methods: ['GET'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function index(OfferRepository $offers): Response
    {
        $supervisor = $this->getUser();
        if (!$supervisor instanceof CompanySupervisor || $supervisor->getCompany() === null) {
            throw $this->createAccessDeniedException('Aucune entreprise n’est associée à ce compte.');
        }

        return $this->render('offer/index.html.twig', [
            'offers' => $offers->findForCompany($supervisor->getCompany()),
        ]);
    }

    #[Route('/manage/{id}', name: 'app_offer_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function show(Offer $offer): Response
    {
        $this->denyAccessUnlessGranted(OfferVoter::MANAGE, $offer);

        return $this->render('offer/show.html.twig', ['offer' => $offer]);
    }

    #[Route('/manage/new', name: 'app_offer_new', methods: ['GET'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function new(): Response
    {
        $form = $this->createForm(OfferType::class, new Offer());

        return $this->render('offer/new.html.twig', ['form' => $form]);
    }

    #[Route('/manage/create', name: 'app_offer_create', methods: ['POST'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function create(Request $request, EntityManagerInterface $em, SkillCatalogService $skills): Response
    {
        $supervisor = $this->getUser();
        if (!$supervisor instanceof CompanySupervisor || $supervisor->getCompany() === null) {
            throw $this->createAccessDeniedException('Aucune entreprise n’est associée à ce compte.');
        }

        $offer = new Offer();
        $form = $this->createForm(OfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $offer->setCompany($supervisor->getCompany());
            $skills->syncOffer($offer, $form->get('skillNames')->getData());
            $em->persist($offer);
            $em->flush();

            $this->addFlash('success', 'Offre créée.');

            return $this->redirectToRoute('app_offer_index');
        }

        return $this->render('offer/new.html.twig', ['form' => $form], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    #[Route('/manage/{id}/edit', name: 'app_offer_edit', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function edit(Offer $offer): Response
    {
        $this->denyAccessUnlessGranted(OfferVoter::MANAGE, $offer);
        $form = $this->createForm(OfferType::class, $offer);

        return $this->render('offer/edit.html.twig', ['form' => $form, 'offer' => $offer]);
    }

    #[Route('/manage/{id}/update', name: 'app_offer_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function update(Request $request, Offer $offer, EntityManagerInterface $em, SkillCatalogService $skills): Response
    {
        $this->denyAccessUnlessGranted(OfferVoter::MANAGE, $offer);
        $form = $this->createForm(OfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $offer->setUpdatedAt(new \DateTimeImmutable());
            $skills->syncOffer($offer, $form->get('skillNames')->getData());
            $em->flush();

            $this->addFlash('success', 'Offre modifiée.');

            return $this->redirectToRoute('app_offer_show', ['id' => $offer->getId()]);
        }

        return $this->render('offer/edit.html.twig', [
            'form' => $form,
            'offer' => $offer,
        ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    #[Route('/manage/{id}/delete', name: 'app_offer_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function delete(Request $request, Offer $offer, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(OfferVoter::MANAGE, $offer);
        if (!$this->isCsrfTokenValid('delete_offer_' . $offer->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $offer->setStatus(OfferStatus::ARCHIVED);
        $offer->setDeletedAt(new \DateTimeImmutable());
        $em->flush();

        $this->addFlash('success', 'Offre archivée.');

        return $this->redirectToRoute('app_offer_index');
    }
}
