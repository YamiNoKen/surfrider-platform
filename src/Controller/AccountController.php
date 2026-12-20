<?php

namespace App\Controller;

use App\Entity\InternshipOffer;
use App\Repository\ApplicationRepository;
use App\Repository\InternshipOfferRepository;
use App\Service\CurrentCompany;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * "My account" pages for each role. They read the same services as the rest of the app,
 * so they work before the User entity exists and switch to the logged-in user later.
 */
#[Route('/account')]
class AccountController extends AbstractController
{
    #[Route('/company', name: 'account_company', methods: ['GET'])]
    public function company(
        CurrentCompany $current,
        InternshipOfferRepository $offers,
        ApplicationRepository $applications,
    ): Response {
        $company = $current->get();

        if ($company === null) {
            $this->addFlash('info', 'Create your company first. Your account page will show it here.');

            return $this->redirectToRoute('company_new');
        }

        $rows = [];
        $totalApplications = 0;

        foreach ($offers->findBy(['company' => $company], ['createdAt' => 'DESC']) as $offer) {
            $count = $applications->count(['internshipOffer' => $offer]);
            $totalApplications += $count;
            $rows[] = ['offer' => $offer, 'applications' => $count];
        }

        $publishedCount = count(array_filter(
            $rows,
            static fn (array $row) => $row['offer']->getStatus() === InternshipOffer::STATUS_PUBLISHED,
        ));

        return $this->render('account/company.html.twig', [
            'company' => $company,
            'rows' => $rows,
            'publishedCount' => $publishedCount,
            'totalApplications' => $totalApplications,
        ]);
    }

    /**
     * Notifications for the company representative, built from live data:
     * new applications to their offers, offer status, and verification.
     * Nothing is stored, so there is no notification table to keep in sync.
     */
    #[Route('/company/notifications', name: 'account_company_notifications', methods: ['GET'])]
    public function companyNotifications(
        CurrentCompany $current,
        InternshipOfferRepository $offers,
        ApplicationRepository $applications,
    ): Response {
        $company = $current->get();

        if ($company === null) {
            $this->addFlash('info', 'Create your company first.');

            return $this->redirectToRoute('company_new');
        }

        $items = [];

        if (!$company->isVerified()) {
            $items[] = [
                'icon' => 'bi-hourglass-split',
                'tone' => 'warning',
                'title' => 'Waiting for verification',
                'text' => 'An administrator needs to verify your company before you can publish offers.',
                'date' => null,
                'status' => null,
            ];
        }

        $recentApplications = $applications->createQueryBuilder('a')
            ->join('a.internshipOffer', 'o')
            ->addSelect('o')
            ->andWhere('o.company = :company')
            ->setParameter('company', $company)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults(30)
            ->getQuery()
            ->getResult();

        foreach ($recentApplications as $application) {
            $items[] = [
                'icon' => 'bi-inbox',
                'tone' => 'primary',
                'title' => 'New application',
                'text' => sprintf('Received for "%s".', $application->getInternshipOffer()->getTitle()),
                'date' => $application->getCreatedAt(),
                'status' => $application->getStatus(),
            ];
        }

        foreach ($offers->findBy(['company' => $company], ['createdAt' => 'DESC'], 10) as $offer) {
            $items[] = [
                'icon' => 'bi-megaphone',
                'tone' => $offer->getStatus() === InternshipOffer::STATUS_PUBLISHED ? 'success' : 'secondary',
                'title' => 'Offer '.$offer->getStatus(),
                'text' => sprintf('"%s" is %s.', $offer->getTitle(), $offer->getStatus()),
                'date' => $offer->getCreatedAt(),
                'status' => null,
            ];
        }

        // Newest first. Items without a date (such as the verification notice) stay on top.
        usort($items, static function (array $a, array $b): int {
            if ($a['date'] === null || $b['date'] === null) {
                return ($a['date'] === null ? 0 : 1) <=> ($b['date'] === null ? 0 : 1);
            }

            return $b['date'] <=> $a['date'];
        });

        return $this->render('account/notifications.html.twig', [
            'company' => $company,
            'items' => array_slice($items, 0, 30),
        ]);
    }

    /** Help and questions for the company representative. */
    #[Route('/company/help', name: 'account_company_help', methods: ['GET'])]
    public function companyHelp(CurrentCompany $current): Response
    {
        return $this->render('account/help.html.twig', [
            'company' => $current->get(),
        ]);
    }

    /** Preview only: the supervision, agreement and evaluation data comes with the accounts module. */
    #[Route('/instructor', name: 'account_instructor', methods: ['GET'])]
    public function instructor(): Response
    {
        return $this->render('account/instructor.html.twig');
    }
}
