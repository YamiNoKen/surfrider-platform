<?php

namespace App\Service;

use App\Entity\ActivityLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class ActivityLogService
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    /** Record an authenticated user's action. The caller flushes with its business transaction. */
    public function record(User $actor, string $action, ?string $entityType = null, ?int $entityId = null, ?array $details = null): ActivityLog
    {
        $log = (new ActivityLog())
            ->setActor($actor)
            ->setAction($action)
            ->setEntityType($entityType)
            ->setEntityId($entityId)
            ->setDetails($details);
        $this->entityManager->persist($log);
        return $log;
    }
}
