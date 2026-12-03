<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\CompanySupervisor;
use App\Entity\Student;
use App\Enum\ApplicationStatus;
use App\Repository\ApplicationRepository;
use App\Security\ApplicationVoter;
use App\Service\ApplicationWorkflow;
use App\Service\NotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use DomainException;

#[Route('/applications')]
class ApplicationController extends AbstractController
{
    #[Route('/my-company', name: 'app_application_company', methods: ['GET'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function company(ApplicationRepository $applications, Request $request): Response
    {
        $supervisor = $this->getUser();
        if (!$supervisor instanceof CompanySupervisor || $supervisor->getCompany() === null) {
            throw $this->createAccessDeniedException('Aucune entreprise n’est associée à ce compte.');
        }

        $status = trim((string) $request->query->get('status', ''));
        $allowedStatuses = array_map(static fn (ApplicationStatus $value): string => $value->value, ApplicationStatus::cases());
        if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
            throw $this->createNotFoundException('Statut de candidature invalide.');
        }

        return $this->render('application/index.html.twig', [
            'applications' => $applications->findByCompany(
                $supervisor->getCompany(),
                $status === '' ? null : ApplicationStatus::from($status)
            ),
            'status' => $status,
        ]);
    }

    #[Route('/my-applications', name: 'app_application_mine', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function mine(ApplicationRepository $applications): Response
    {
        $student = $this->getUser();
        if (!$student instanceof Student) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('application/mine.html.twig', [
            'applications' => $applications->findByStudent($student),
        ]);
    }

    #[Route('/{id}/accept', name: 'app_application_accept', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function accept(
        Request $request,
        Application $application,
        ApplicationWorkflow $workflow,
        NotificationService $notifications
    ): Response {
        $this->denyAccessUnlessGranted(ApplicationVoter::REVIEW, $application);
        if (!$this->isCsrfTokenValid('accept', $request->request->get('token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $workflow->accept($application);
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('app_application_company');
        }

        $notifications->applicationResult(
            $application->getStudent(),
            $application->getOffer()->getTitle(),
            ApplicationStatus::ACCEPTED->value,
            $application->getId()
        );
        $this->addFlash('success', 'Candidature acceptée; le stage est en attente de convention.');

        return $this->redirectToRoute('app_application_company');
    }

    #[Route('/{id}/reject', name: 'app_application_reject', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function reject(
        Request $request,
        Application $application,
        ApplicationWorkflow $workflow,
        NotificationService $notifications
    ): Response {
        $this->denyAccessUnlessGranted(ApplicationVoter::REVIEW, $application);
        if (!$this->isCsrfTokenValid('reject', $request->request->get('token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $workflow->reject($application);
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('app_application_company');
        }

        $notifications->applicationResult(
            $application->getStudent(),
            $application->getOffer()->getTitle(),
            ApplicationStatus::REJECTED->value,
            $application->getId()
        );
        $this->addFlash('success', 'Candidature refusée.');

        return $this->redirectToRoute('app_application_company');
    }
}
