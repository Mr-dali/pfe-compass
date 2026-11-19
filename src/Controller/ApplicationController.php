<?php

namespace App\Controller;

use App\Entity\Application;
use App\Repository\ApplicationRepository;
use App\Repository\OfferRepository;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/applications')]
class ApplicationController extends AbstractController
{
    /**
     * Admin sees all applications
     */
    #[Route('', name: 'app_application_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function index(ApplicationRepository $applications, Request $request): Response
    {
        $status = $request->query->get('status', '');

        $qb = $applications->createQueryBuilder('a')
            ->leftJoin('a.student', 's')
            ->leftJoin('a.offer', 'o')
            ->orderBy('a.createdAt', 'DESC');

        if ($status) {
            $qb->where('a.status = :status')->setParameter('status', $status);
        }

        return $this->render('application/index.html.twig', [
            'applications' => $qb->getQuery()->getResult(),
            'status' => $status,
        ]);
    }

    /**
     * Company supervisor sees applications for their company's offers
     */
    #[Route('/my-company', name: 'app_application_company', methods: ['GET'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function company(OfferRepository $offers, ApplicationRepository $applications, Request $request): Response
    {
        $company = $this->getUser()->getCompany();
        $companyOffers = $offers->findBy(['company' => $company]);
        $offerIds = array_map(fn($o) => $o->getId(), $companyOffers);

        $status = $request->query->get('status', '');

        $qb = $applications->createQueryBuilder('a')
            ->leftJoin('a.student', 's')
            ->leftJoin('a.offer', 'o')
            ->where('a.offer IN (:offerIds)')
            ->setParameter('offerIds', $offerIds)
            ->orderBy('a.createdAt', 'DESC');

        if ($status) {
            $qb->andWhere('a.status = :status')->setParameter('status', $status);
        }

        return $this->render('application/index.html.twig', [
            'applications' => $qb->getQuery()->getResult(),
            'status' => $status,
        ]);
    }

    /**
     * Student sees their own applications
     */
    #[Route('/my-applications', name: 'app_application_mine', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function mine(ApplicationRepository $applications): Response
    {
        $student = $this->getUser();

        return $this->render('application/mine.html.twig', [
            'applications' => $applications->findByStudent($student),
        ]);
    }

    /**
     * Accept an application — Admin or Company Supervisor for their company's offers
     */
    #[Route('/{id}/accept', name: 'app_application_accept', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function accept(Request $request, Application $application, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager, NotificationService $notifService): Response
    {
        $user = $this->getUser();

        // Admin can accept any application
        if (!$this->isGranted('ROLE_ADMIN')) {
            // Company supervisor can only accept applications for their company's offers
            if (!$this->isGranted('ROLE_COMPANY_SUPERVISOR')) {
                $this->addFlash('error', 'Accès non autorisé.');
                return $this->redirectToRoute('app_application_mine');
            }
            $company = $user->getCompany();
            $offerCompany = $application->getOffer()->getCompany();
            if ($company !== $offerCompany) {
                $this->addFlash('error', 'Accès non autorisé.');
                return $this->redirectToRoute('app_application_company');
            }
            $redirectRoute = 'app_application_company';
        } else {
            $redirectRoute = 'app_application_index';
        }

        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('accept', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute($redirectRoute);
        }

        $application->setStatus('Accepted');
        $em->flush();

        $student = $application->getStudent();
        $offer = $application->getOffer();
        $notifService->applicationResult($student, $offer->getTitle(), 'Accepted', $application->getId());

        $this->addFlash('success', 'Candidature acceptée.');
        return $this->redirectToRoute($redirectRoute);
    }

    /**
     * Reject an application — Admin or Company Supervisor for their company's offers
     */
    #[Route('/{id}/reject', name: 'app_application_reject', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function reject(Request $request, Application $application, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager, NotificationService $notifService): Response
    {
        $user = $this->getUser();

        // Admin can reject any application
        if (!$this->isGranted('ROLE_ADMIN')) {
            // Company supervisor can only reject applications for their company's offers
            if (!$this->isGranted('ROLE_COMPANY_SUPERVISOR')) {
                $this->addFlash('error', 'Accès non autorisé.');
                return $this->redirectToRoute('app_application_mine');
            }
            $company = $user->getCompany();
            $offerCompany = $application->getOffer()->getCompany();
            if ($company !== $offerCompany) {
                $this->addFlash('error', 'Accès non autorisé.');
                return $this->redirectToRoute('app_application_company');
            }
            $redirectRoute = 'app_application_company';
        } else {
            $redirectRoute = 'app_application_index';
        }

        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('reject', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute($redirectRoute);
        }

        $application->setStatus('Rejected');
        $em->flush();

        $student = $application->getStudent();
        $offer = $application->getOffer();
        $notifService->applicationResult($student, $offer->getTitle(), 'Rejected', $application->getId());

        $this->addFlash('success', 'Candidature refusée.');
        return $this->redirectToRoute($redirectRoute);
    }
}
