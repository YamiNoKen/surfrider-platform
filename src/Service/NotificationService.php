<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\StudentProfile;
use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /** Persists a notification. The caller flushes. */
    public function notify(StudentProfile $recipient, string $message): Notification
    {
        $notification = (new Notification())
            ->setRecipient($recipient)
            ->setMessage($message);
        $this->em->persist($notification);

        return $notification;
    }
}