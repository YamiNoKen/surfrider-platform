<?php

namespace App\Tests\Entity;

use App\Entity\Notification;
use PHPUnit\Framework\TestCase;

class NotificationTest extends TestCase
{
    public function testMarkAsReadChangesUnreadNotificationToRead(): void
    {
        $notification = new Notification();

        self::assertFalse($notification->isRead());

        $notification->markAsRead();

        self::assertTrue($notification->isRead());
    }
}
