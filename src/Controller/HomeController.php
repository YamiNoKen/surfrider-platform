<?php

namespace App\Controller;

use App\Entity\InternshipOffer;
use App\Repository\CompanyRepository;
use App\Repository\InternshipOfferRepository;
use App\Repository\SkillRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(CompanyRepository $companies, InternshipOfferRepository $offers, SkillRepository $skills): Response
    {
        return $this->render('home/index.html.twig', [
            'companyCount' => $companies->count([]),
            'verifiedCount' => $companies->count(['verified' => true]),
            'publishedCount' => $offers->count(['status' => InternshipOffer::STATUS_PUBLISHED]),
            'draftCount' => $offers->count(['status' => InternshipOffer::STATUS_DRAFT]),
            'skillCount' => $skills->count([]),
            'recentOffers' => $offers->findBy([], ['createdAt' => 'DESC'], 5),
        ]);
    }
}
