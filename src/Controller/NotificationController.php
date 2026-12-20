<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class NotificationController extends AbstractController
{
    #[Route('/notifications', name: 'notification_index', methods: ['GET'])]
    public function index(NotificationRepository $notifications): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('notification/index.html.twig', [
            'notifications' => $notifications->findLatestForUser($user),
            'unread' => $notifications->countUnread($user),
        ]);
    }

    #[Route('/notifications/unread-count', name: 'notification_unread_count', methods: ['GET'])]
    public function unreadCount(NotificationRepository $notifications): JsonResponse
    {
        $user = $this->getUser();
        return new JsonResponse([
            'count' => $user instanceof User ? $notifications->countUnread($user) : 0,
        ]);
    }

    #[Route('/notifications/{id}/read', name: 'notification_read', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function markRead(Notification $notification, Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || $notification->getRecipient()?->getId() !== $user->getId()) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('notification'.$notification->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('notification_index');
        }

        if (!$notification->isRead()) {
            $notification->setIsRead(true);
            $em->flush();
        }
        return $this->redirectToRoute('notification_index');
    }

    #[Route('/notifications/read-all', name: 'notification_read_all', methods: ['POST'])]
    public function readAll(Request $request, NotificationRepository $notifications): Response
    {
        $user = $this->getUser();
        if ($user instanceof User && $this->isCsrfTokenValid('notifications_read', (string) $request->request->get('_token'))) {
            $notifications->markAllRead($user);
            $this->addFlash('success', 'All notifications marked as read.');
        }
        return $this->redirectToRoute('notification_index');
    }
}
