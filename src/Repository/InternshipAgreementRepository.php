<?php

namespace App\Repository;

use App\Entity\InternshipAgreement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<InternshipAgreement> */
class InternshipAgreementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, InternshipAgreement::class); }

    /** @return array<string, int> */
    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('agreement')
            ->select('agreement.status AS status, COUNT(agreement.id) AS total')
            ->groupBy('agreement.status')
            ->getQuery()
            ->getArrayResult();

        $counts = array_fill_keys(InternshipAgreement::STATUSES, 0);
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }
}
