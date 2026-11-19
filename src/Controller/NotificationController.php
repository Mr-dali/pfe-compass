<?php

namespace App\Controller;

use App\Repository\NotificationRepository;
use App\Service\NotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class NotificationController extends AbstractController
{
    #[Route('/notifications', name: 'app_notification_index')]
    public function index(NotificationService $service): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $notifications = $service->getRecent($user);
        return $this->render('notification/index.html.twig', [
            'notifications' => $notifications,
        ]);
    }

    #[Route('/notifications/{id}/read', name: 'app_notification_read', requirements: ['id' => '\d+'])]
    public function read(int $id, NotificationService $service, NotificationRepository $repo): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse(['error' => 'Unauthorized'], 401);
        }

        $notification = $repo->find($id);
        if (!$notification || $notification->getUser() !== $user) {
            return new JsonResponse(['error' => 'Not found'], 404);
        }

        $service->markRead($notification);
        return new JsonResponse(['success' => true]);
    }

    #[Route('/notifications/read-all', name: 'app_notification_read_all', methods: ['POST'])]
    public function readAll(NotificationService $service): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse(['error' => 'Unauthorized'], 401);
        }

        $service->markAllRead($user);
        return new JsonResponse(['success' => true]);
    }

    #[Route('/notifications/count', name: 'app_notification_count')]
    public function count(NotificationService $service): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse(['count' => 0]);
        }

        return new JsonResponse(['count' => $service->getUnreadCount($user)]);
    }
}
