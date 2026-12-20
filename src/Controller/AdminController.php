<?php

namespace App\Controller;

use App\Entity\Administrator;
use App\Entity\Company;
use App\Entity\User;
use App\Repository\CompanyRepository;
use App\Repository\UserRepository;
use App\Service\AdminStatisticsService;
use App\Service\UserManagementService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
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

    #[Route('/activity', name: 'app_admin_activity', methods: ['GET'])]
    public function activity(AdminStatisticsService $statistics): Response
    {
        return $this->render('admin/activity.html.twig', [
            'activities' => $statistics->getRecentActivity(200),
        ]);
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
                        $company = $companies->find((int) $request->request->get('company_id'));
                        if (!$company instanceof Company) {
                            throw new \InvalidArgumentException('Select a valid company.');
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
