<?php

namespace App\Repository;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Notification> */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, Notification::class); }
    /** @return Notification[] */
    public function findLatestForUser(User $user, int $limit = 50): array
    {
        return $this->findBy(['recipient' => $user], ['createdAt' => 'DESC', 'id' => 'DESC'], $limit);
    }
    public function countUnread(User $user): int { return $this->count(['recipient' => $user, 'isRead' => false]); }
    public function markAllRead(User $user): void
    {
        $this->getEntityManager()->createQuery('UPDATE App\\Entity\\Notification n SET n.isRead = true WHERE n.recipient = :user AND n.isRead = false')
            ->setParameter('user', $user)->execute();
    }
}
