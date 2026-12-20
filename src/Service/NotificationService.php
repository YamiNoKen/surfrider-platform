<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    /** Persist a notification for any authenticated account; the caller flushes. */
    public function notify(User $recipient, string $message): Notification
    {
        $notification = (new Notification())->setRecipient($recipient)->setMessage($message);
        $this->entityManager->persist($notification);
        return $notification;
    }
}
