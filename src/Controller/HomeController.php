<?php

namespace App\Controller;

use App\Entity\AcademicSupervisor;
use App\Entity\Administrator;
use App\Entity\CompanyRepresentative;
use App\Entity\InternshipOffer;
use App\Entity\User;
use App\Repository\InternshipOfferRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(InternshipOfferRepository $offers): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        if ($user instanceof Administrator) {
            return $this->redirectToRoute('app_admin_dashboard');
        }
        if ($user instanceof AcademicSupervisor) {
            return $this->redirectToRoute('app_supervisor_agreements');
        }

        if ($user instanceof CompanyRepresentative) {
            $company = $user->getCompany();
            $recentOffers = $company?->getOffers()->toArray() ?? [];
            usort($recentOffers, static fn (InternshipOffer $a, InternshipOffer $b): int =>
                ($b->getCreatedAt()?->getTimestamp() ?? 0) <=> ($a->getCreatedAt()?->getTimestamp() ?? 0)
            );

            return $this->render('home/index.html.twig', [
                'role' => 'company',
                'user' => $user,
                'company' => $company,
                'recentOffers' => array_slice($recentOffers, 0, 5),
                'publishedCount' => $company?->getOffers()->filter(
                    static fn (InternshipOffer $offer): bool => $offer->getStatus() === InternshipOffer::STATUS_PUBLISHED
                )->count() ?? 0,
                'draftCount' => $company?->getOffers()->filter(
                    static fn (InternshipOffer $offer): bool => $offer->getStatus() === InternshipOffer::STATUS_DRAFT
                )->count() ?? 0,
            ]);
        }

        return $this->render('home/index.html.twig', [
            'role' => 'student',
            'user' => $user,
            'profile' => $user->getStudentProfile(),
            'recentOffers' => $offers->findBy(['status' => InternshipOffer::STATUS_PUBLISHED], ['createdAt' => 'DESC'], 5),
        ]);
    }
}
