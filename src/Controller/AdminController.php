<?php

namespace App\Controller;

use App\Entity\Administrator;
use App\Entity\Company;
use App\Entity\User;
use App\Repository\ActivityLogRepository;
use App\Repository\CompanyRepository;
use App\Repository\UserRepository;
use App\Service\ActivityLogService;
use App\Service\AdminStatisticsService;
use App\Service\NotificationService;
use App\Service\UserManagementService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin')]
class AdminController extends AbstractController
{
    #[Route('', name: 'app_admin_dashboard', methods: ['GET'])]
    public function dashboard(AdminStatisticsService $statistics): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'statistics' => $statistics->getDashboardStatistics(),
            'recentActivity' => $statistics->getRecentActivity(10),
        ]);
    }

    #[Route('/companies', name: 'app_admin_companies', methods: ['GET'])]
    public function companies(CompanyRepository $companies): Response
    {
        return $this->render('admin/companies.html.twig', [
            'companies' => $companies->findBy([], ['verified' => 'ASC', 'name' => 'ASC']),
        ]);
    }

    #[Route('/companies/{id<\d+>}/verify', name: 'app_admin_company_verify', methods: ['POST'])]
    public function verifyCompany(
        Company $company,
        Request $request,
        EntityManagerInterface $entityManager,
        ActivityLogService $activityLog,
        NotificationService $notifications
    ): Response {
        if (!$this->isCsrfTokenValid('verify_company_'.$company->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid security token.');
        }

        if (!$company->isVerified()) {
            $company->setVerified(true);

            $admin = $this->getUser();
            if ($admin instanceof User) {
                $activityLog->record($admin, 'company.verified', 'Company', $company->getId(), [
                    'company_name' => $company->getName(),
                ]);
            }

            foreach ($company->getRepresentatives() as $representative) {
                $notifications->notify(
                    $representative,
                    sprintf('Your company "%s" has been verified. You can now publish internship offers.', $company->getName())
                );
            }

            $entityManager->flush();
            $this->addFlash('success', sprintf('%s has been verified. Its offers can now be published.', $company->getName()));
        } else {
            $this->addFlash('info', 'This company is already verified.');
        }

        return $this->redirectToRoute('app_admin_companies');
    }

    #[Route('/activity', name: 'app_admin_activity', methods: ['GET'])]
    public function activity(Request $request, ActivityLogRepository $activityLogs, UserRepository $users): Response
    {
        $action = trim((string) $request->query->get('action', ''));
        $actorId = $request->query->getInt('actor');
        $fromText = trim((string) $request->query->get('from', ''));
        $toText = trim((string) $request->query->get('to', ''));

        $query = $activityLogs->createQueryBuilder('log')
            ->addSelect('actor')
            ->join('log.actor', 'actor')
            ->orderBy('log.createdAt', 'DESC')
            ->addOrderBy('log.id', 'DESC')
            ->setMaxResults(200);

        if ($action !== '') {
            $query->andWhere('log.action LIKE :action')->setParameter('action', '%'.$action.'%');
        }
        if ($actorId > 0) {
            $query->andWhere('actor.id = :actor')->setParameter('actor', $actorId);
        }

        try {
            if ($fromText !== '') {
                $query->andWhere('log.createdAt >= :from')->setParameter('from', new \DateTimeImmutable($fromText.' 00:00:00'));
            }
            if ($toText !== '') {
                $query->andWhere('log.createdAt < :to')->setParameter('to', (new \DateTimeImmutable($toText.' 00:00:00'))->modify('+1 day'));
            }
        } catch (\Exception) {
            $this->addFlash('error', 'Enter valid dates for the activity filter.');
            $fromText = '';
            $toText = '';
        }

        return $this->render('admin/activity.html.twig', [
            'activities' => $query->getQuery()->getResult(),
            'users' => $users->findBy([], ['lastName' => 'ASC', 'firstName' => 'ASC']),
            'filters' => ['action' => $action, 'actor' => $actorId, 'from' => $fromText, 'to' => $toText],
        ]);
    }

    #[Route('/reports/export.csv', name: 'app_admin_export_report', methods: ['GET'])]
    public function exportReport(AdminStatisticsService $statisticsService): Response
    {
        $statistics = $statisticsService->getDashboardStatistics();

        $response = new StreamedResponse(static function () use ($statistics): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['Metric', 'Value']);

            foreach (['users', 'students', 'companies', 'applications', 'activity_last_30_days'] as $metric) {
                fputcsv($stream, [$metric, $statistics[$metric]]);
            }

            fputcsv($stream, []);
            fputcsv($stream, ['Application status', 'Count']);
            foreach ($statistics['applications_by_status'] as $status => $count) {
                fputcsv($stream, [$status, $count]);
            }

            fputcsv($stream, []);
            fputcsv($stream, ['Agreement status', 'Count']);
            foreach ($statistics['agreements_by_status'] as $status => $count) {
                fputcsv($stream, [$status, $count]);
            }

            fputcsv($stream, []);
            fputcsv($stream, ['Evaluation type', 'Count']);
            foreach ($statistics['evaluations_by_type'] as $type => $count) {
                fputcsv($stream, [$type, $count]);
            }

            fclose($stream);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="stagehub-report-'.date('Y-m-d').'.csv"');

        return $response;
    }

    #[Route('/users', name: 'app_admin_users', methods: ['GET'])]
    public function users(UserRepository $users): Response
    {
        return $this->render('admin/users.html.twig', [
            'users' => $users->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/users/create', name: 'app_admin_user_create', methods: ['GET', 'POST'])]
    public function createUser(
        Request $request,
        CsrfTokenManagerInterface $csrfTokenManager,
        UserManagementService $userManagement,
        CompanyRepository $companies,
        EntityManagerInterface $entityManager
    ): Response {
        if ($request->isMethod('POST')) {
            $token = new CsrfToken('admin_create_user', (string) $request->request->get('_token'));
            if (!$csrfTokenManager->isTokenValid($token)) {
                $this->addFlash('error', 'The form expired. Please try again.');
            } else {
                try {
                    $type = (string) $request->request->get('account_type');
                    $email = (string) $request->request->get('email');
                    $firstName = (string) $request->request->get('firstName');
                    $lastName = (string) $request->request->get('lastName');
                    $password = (string) $request->request->get('password');

                    $admin = $this->getUser();
                    if (!$admin instanceof Administrator) {
                        throw new \DomainException('An administrator account is required.');
                    }

                    if ($type === 'supervisor') {
                        $userManagement->createAcademicSupervisor($admin, $email, $firstName, $lastName, $password);
                    } elseif ($type === 'company_representative') {
                        $companyValue = trim((string) $request->request->get('company_id', ''));
                        $companyId = $companyValue === '' ? null : filter_var($companyValue, FILTER_VALIDATE_INT);
                        if ($companyValue !== '' && ($companyId === false || $companyId < 1)) {
                            throw new \InvalidArgumentException('Select a valid company or leave the field empty.');
                        }

                        $company = $companyId !== null ? $companies->find($companyId) : null;
                        if ($companyId !== null && !($company instanceof Company)) {
                            throw new \InvalidArgumentException('The selected company does not exist.');
                        }

                        $userManagement->createCompanyRepresentative($admin, $company, $email, $firstName, $lastName, $password);
                    } elseif ($type === 'administrator') {
                        $userManagement->createAdministrator($admin, $email, $firstName, $lastName, $password);
                    } else {
                        throw new \InvalidArgumentException('Select a valid account type.');
                    }

                    $entityManager->flush();
                    $this->addFlash('success', 'The account has been created.');
                    return $this->redirectToRoute('app_admin_users');
                } catch (\DomainException | \InvalidArgumentException $exception) {
                    $this->addFlash('error', $exception->getMessage());
                }
            }
        }

        return $this->render('admin/create_user.html.twig', [
            'companies' => $companies->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/users/{id<\d+>}/reset-password', name: 'app_admin_user_reset_password', methods: ['GET', 'POST'])]
    public function resetPassword(
        User $account,
        Request $request,
        CsrfTokenManagerInterface $csrfTokenManager,
        UserManagementService $userManagement,
        EntityManagerInterface $entityManager
    ): Response {
        $admin = $this->getUser();
        if (!$admin instanceof Administrator) {
            throw $this->createAccessDeniedException();
        }

        $tokenId = 'admin_reset_password_'.$account->getId();
        if ($request->isMethod('POST')) {
            $token = new CsrfToken($tokenId, (string) $request->request->get('_token'));
            if (!$csrfTokenManager->isTokenValid($token)) {
                $this->addFlash('error', 'The form expired. Please try again.');
            } else {
                try {
                    $password = (string) $request->request->get('password');
                    $confirmation = (string) $request->request->get('password_confirmation');
                    if ($password !== $confirmation) {
                        throw new \InvalidArgumentException('The password confirmation does not match.');
                    }

                    $userManagement->resetPassword($admin, $account, $password);
                    $entityManager->flush();
                    $this->addFlash('success', 'The password has been reset. Share the new password securely with the account owner.');
                    return $this->redirectToRoute('app_admin_users');
                } catch (\DomainException | \InvalidArgumentException $exception) {
                    $this->addFlash('error', $exception->getMessage());
                }
            }
        }

        return $this->render('admin/reset_password.html.twig', [
            'account' => $account,
            'tokenId' => $tokenId,
        ]);
    }
}
