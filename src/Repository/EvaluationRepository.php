<?php

namespace App\Repository;

use App\Entity\Evaluation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Evaluation> */
class EvaluationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, Evaluation::class); }

    /** @return array<string, int> */
    public function countByType(): array
    {
        $rows = $this->createQueryBuilder('evaluation')
            ->select('evaluation.type AS type, COUNT(evaluation.id) AS total')
            ->groupBy('evaluation.type')
            ->getQuery()
            ->getArrayResult();

        $counts = array_fill_keys(Evaluation::TYPES, 0);
        foreach ($rows as $row) {
            $counts[$row['type']] = (int) $row['total'];
        }
        return $counts;
    }
}
