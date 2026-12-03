<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use App\Service\NotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class NotificationController extends AbstractController
{
    #[Route('/notifications', name: 'app_notification_index')]
    public function index(NotificationService $service): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->currentUser();

        $notifications = $service->getRecent($user);
        return $this->render('notification/index.html.twig', [
            'notifications' => $notifications,
            'unreadCount' => $service->getUnreadCount($user),
        ]);
    }

    #[Route('/notifications/recent', name: 'app_notification_recent', methods: ['GET'])]
    public function recent(
        NotificationService $service,
        CsrfTokenManagerInterface $csrfTokens,
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->currentUser();
        $notifications = $service->getRecent($user, 5);

        return new JsonResponse([
            'unreadCount' => $service->getUnreadCount($user),
            'notifications' => array_map(
                function (Notification $notification) use ($csrfTokens): array {
                    return [
                        'title' => $notification->getTitle(),
                        'message' => $notification->getMessage(),
                        'createdAt' => $notification->getCreatedAt()->format('d/m/Y H:i'),
                        'isRead' => $notification->isRead(),
                        'typeIcon' => $notification->getTypeIcon(),
                        'readToken' => $notification->isRead()
                            ? null
                            : $csrfTokens->getToken('read_' . $notification->getId())->getValue(),
                    ];
                },
                $notifications,
            ),
        ]);
    }

    #[Route('/notifications/{id}/read', name: 'app_notification_read', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function read(
        int $id,
        Request $request,
        NotificationService $service,
        NotificationRepository $repo,
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid('read_' . $id, $token)) {
            return new JsonResponse(['error' => 'Jeton CSRF invalide.'], Response::HTTP_FORBIDDEN);
        }

        $notification = $repo->find($id);
        if (!$notification || $notification->getUser() !== $this->currentUser()) {
            return new JsonResponse(['error' => 'Notification introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $service->markRead($notification);
        return new JsonResponse(['success' => true]);
    }

    #[Route('/notifications/read-all', name: 'app_notification_read_all', methods: ['POST'])]
    public function readAll(Request $request, NotificationService $service): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid('read_all', $token)) {
            return new JsonResponse(['error' => 'Jeton CSRF invalide.'], Response::HTTP_FORBIDDEN);
        }

        $service->markAllRead($this->currentUser());
        return new JsonResponse(['success' => true]);
    }

    #[Route('/notifications/count', name: 'app_notification_count')]
    public function count(NotificationService $service): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        return new JsonResponse(['count' => $service->getUnreadCount($this->currentUser())]);
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
