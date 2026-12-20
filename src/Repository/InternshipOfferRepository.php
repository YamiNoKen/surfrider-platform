<?php

namespace App\Repository;

use App\Entity\InternshipOffer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<InternshipOffer> */
class InternshipOfferRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InternshipOffer::class);
    }

    /**
     * Searches published offers by optional keyword, skill, city and duration.
     * City matching ignores case and accepts partial names, so "tun" finds "Tunis".
     *
     * @param array{q?: string, skill?: int|null, city?: string, minWeeks?: int|null, maxWeeks?: int|null} $criteria
     */
    public function findPublishedByFilters(array $criteria, int $page = 1, int $perPage = 10): Paginator
    {
        $qb = $this->createQueryBuilder('o')
            ->leftJoin('o.company', 'c')->addSelect('c')
            ->leftJoin('o.skills', 's')->addSelect('s')
            ->andWhere('o.status = :published')
            ->setParameter('published', InternshipOffer::STATUS_PUBLISHED)
            ->orderBy('o.createdAt', 'DESC');

        if (!empty($criteria['q'])) {
            $qb->andWhere('o.title LIKE :q OR o.description LIKE :q OR c.name LIKE :q')
               ->setParameter('q', '%'.$criteria['q'].'%');
        }
        if (!empty($criteria['skill'])) {
            $qb->andWhere('s.id = :skill')->setParameter('skill', $criteria['skill']);
        }
        if (!empty($criteria['city'])) {
            $qb->andWhere('LOWER(o.city) LIKE :city')
               ->setParameter('city', '%'.mb_strtolower($criteria['city']).'%');
        }
        if (!empty($criteria['minWeeks'])) {
            $qb->andWhere('o.durationWeeks >= :minWeeks')->setParameter('minWeeks', $criteria['minWeeks']);
        }
        if (!empty($criteria['maxWeeks'])) {
            $qb->andWhere('o.durationWeeks <= :maxWeeks')->setParameter('maxWeeks', $criteria['maxWeeks']);
        }

        $qb->setFirstResult(($page - 1) * $perPage)->setMaxResults($perPage);

        return new Paginator($qb, fetchJoinCollection: true);
    }
}
