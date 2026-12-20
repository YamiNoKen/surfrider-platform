<?php

namespace App\Repository;

use App\Entity\InternshipAgreement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<InternshipAgreement> */
class InternshipAgreementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, InternshipAgreement::class); }
}
