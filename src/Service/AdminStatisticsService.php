<?php

namespace App\Service;

use App\Entity\ActivityLog;
use App\Entity\Application;
use App\Entity\Company;
use App\Entity\Evaluation;
use App\Entity\InternshipAgreement;
use App\Entity\StudentProfile;
use App\Entity\User;
use App\Repository\ActivityLogRepository;
use App\Repository\ApplicationRepository;
use App\Repository\EvaluationRepository;
use App\Repository\InternshipAgreementRepository;
use Doctrine\ORM\EntityManagerInterface;

class AdminStatisticsService
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    /** Aggregate the key placement and administration figures for the admin dashboard. */
    public function getDashboardStatistics(): array
    {
        /** @var ApplicationRepository $applications */
        $applications = $this->entityManager->getRepository(Application::class);
        /** @var ActivityLogRepository $activityLogs */
        $activityLogs = $this->entityManager->getRepository(ActivityLog::class);
        /** @var EvaluationRepository $evaluations */
        $evaluations = $this->entityManager->getRepository(Evaluation::class);
        /** @var InternshipAgreementRepository $agreements */
        $agreements = $this->entityManager->getRepository(InternshipAgreement::class);

        return [
            'users' => $this->entityManager->getRepository(User::class)->count([]),
            'students' => $this->entityManager->getRepository(StudentProfile::class)->count([]),
            'companies' => $this->entityManager->getRepository(Company::class)->count([]),
            'applications' => $this->entityManager->getRepository(Application::class)->count([]),
            'applications_by_status' => $applications->countByStatus(),
            'agreements_by_status' => $agreements->countByStatus(),
            'evaluations_by_type' => $evaluations->countByType(),
            'activity_last_30_days' => $activityLogs->countSince(new \DateTimeImmutable('-30 days')),
        ];
    }

    /** @return ActivityLog[] */
    public function getRecentActivity(int $limit = 100): array
    {
        /** @var ActivityLogRepository $repository */
        $repository = $this->entityManager->getRepository(ActivityLog::class);
        return $repository->findRecent($limit);
    }
}
