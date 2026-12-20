<?php

namespace App\Repository;

use App\Entity\Notification;
use App\Entity\StudentProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Notification> */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    /** @return Notification[] */
    public function findLatestForStudent(StudentProfile $student, int $limit = 50): array
    {
        return $this->findBy(['recipient' => $student], ['createdAt' => 'DESC', 'id' => 'DESC'], $limit);
    }

    public function countUnread(StudentProfile $student): int
    {
        return $this->count(['recipient' => $student, 'isRead' => false]);
    }

    public function markAllRead(StudentProfile $student): void
    {
        $this->getEntityManager()->createQuery(
            'UPDATE App\Entity\Notification n SET n.isRead = true WHERE n.recipient = :student AND n.isRead = false'
        )->setParameter('student', $student)->execute();
    }
}