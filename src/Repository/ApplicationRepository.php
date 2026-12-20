<?php

namespace App\Repository;

use App\Entity\Application;
use App\Entity\InternshipOffer;
use App\Entity\StudentProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Application> */
class ApplicationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Application::class);
    }

    /** @return Application[] */
    public function findAcceptedWithoutAgreement(): array
    {
        return $this->createQueryBuilder('application')
            ->addSelect('profile', 'student', 'offer', 'company')
            ->join('application.studentProfile', 'profile')
            ->join('profile.user', 'student')
            ->join('application.internshipOffer', 'offer')
            ->join('offer.company', 'company')
            ->leftJoin('application.internshipAgreement', 'agreement')
            ->andWhere('application.status = :status')
            ->andWhere('agreement.id IS NULL')
            ->setParameter('status', Application::STATUS_ACCEPTED)
            ->orderBy('application.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return array<string, int> */
    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('application')
            ->select('application.status AS status, COUNT(application.id) AS total')
            ->groupBy('application.status')
            ->getQuery()
            ->getArrayResult();

        $counts = array_fill_keys(Application::STATUSES, 0);
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    /** Has this student already applied to this offer (whatever the status)? */
    public function hasApplied(StudentProfile $student, InternshipOffer $offer): bool
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->andWhere('a.studentProfile = :student')
            ->andWhere('a.internshipOffer = :offer')
            ->setParameter('student', $student)
            ->setParameter('offer', $offer)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    /** Paginated list of a student's applications, optionally filtered by status. */
    public function paginateForStudent(StudentProfile $student, ?string $status, int $page, int $perPage = 5): Paginator
    {
        $qb = $this->createQueryBuilder('a')
            ->addSelect('o', 'c')
            ->join('a.internshipOffer', 'o')
            ->join('o.company', 'c')
            ->andWhere('a.studentProfile = :student')
            ->setParameter('student', $student)
            ->orderBy('a.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        if ($status !== null) {
            $qb->andWhere('a.status = :status')->setParameter('status', $status);
        }

        return new Paginator($qb, true);
    }
}