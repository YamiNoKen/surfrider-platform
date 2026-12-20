<?php

namespace App\Controller;

use App\Service\AdminStatisticsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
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
}
