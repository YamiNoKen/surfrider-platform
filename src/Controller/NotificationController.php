<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Repository\NotificationRepository;
use App\Service\CurrentStudentProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class NotificationController extends AbstractController
{
    public function __construct(
        private readonly CurrentStudentProvider $current,
        private readonly NotificationRepository $notifications,
    ) {
    }

    #[Route('/notifications', name: 'notification_index', methods: ['GET'])]
    public function index(): Response
    {
        $student = $this->current->get();
        if ($student === null) {
            $this->addFlash('info', 'Create your student profile first.');
            return $this->redirectToRoute('student_profile');
        }

        return $this->render('notification/index.html.twig', [
            'notifications' => $this->notifications->findLatestForStudent($student),
            'unread' => $this->notifications->countUnread($student),
        ]);
    }

    /** Number of unread notifications, read by the bell in the page header every 30 seconds. */
    #[Route('/notifications/unread-count', name: 'notification_unread_count', methods: ['GET'])]
    public function unreadCount(): JsonResponse
    {
        $student = $this->current->get();

        return new JsonResponse([
            'count' => $student === null ? 0 : $this->notifications->countUnread($student),
        ]);
    }

    /** Marks one notification as read. The unread count goes down by one. */
    #[Route('/notifications/{id}/read', name: 'notification_read', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function markRead(Notification $notification, Request $request, EntityManagerInterface $em): Response
    {
        $student = $this->current->get();
        if ($student === null || $notification->getRecipient() !== $student) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('notification' . $notification->getId(), (string) $request->request->get('_token'))) {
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
    public function readAll(Request $request): Response
    {
        $student = $this->current->get();
        if ($student !== null && $this->isCsrfTokenValid('notifications_read', (string) $request->request->get('_token'))) {
            $this->notifications->markAllRead($student);
            $this->addFlash('success', 'All notifications marked as read.');
        }

        return $this->redirectToRoute('notification_index');
    }
}
