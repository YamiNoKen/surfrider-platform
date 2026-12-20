<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\User;
use App\Repository\ApplicationRepository;
use App\Service\ApplicationWorkflow;
use App\Service\CurrentCompany;
use App\Service\FileStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/company/applications')]
#[IsGranted('ROLE_COMPANY')]
class CompanyApplicationController extends AbstractController
{
    #[Route('', name: 'company_applications', methods: ['GET'])]
    public function index(
        Request $request,
        CurrentCompany $currentCompany,
        ApplicationRepository $applications
    ): Response {
        $company = $currentCompany->get();
        if ($company === null) {
            $this->addFlash('info', 'Create your company profile before reviewing applications.');
            return $this->redirectToRoute('company_new');
        }

        $status = $request->query->getString('status');
        if (!in_array($status, Application::STATUSES, true)) {
            $status = null;
        }

        $query = $applications->createQueryBuilder('application')
            ->addSelect('profile', 'student', 'offer')
            ->join('application.studentProfile', 'profile')
            ->join('profile.user', 'student')
            ->join('application.internshipOffer', 'offer')
            ->andWhere('offer.company = :company')
            ->setParameter('company', $company)
            ->orderBy('application.createdAt', 'DESC');

        if ($status !== null) {
            $query->andWhere('application.status = :status')->setParameter('status', $status);
        }

        return $this->render('application/company.html.twig', [
            'applications' => $query->getQuery()->getResult(),
            'status' => $status,
            'statuses' => Application::STATUSES,
        ]);
    }

    #[Route('/{id<\d+>}/status', name: 'company_application_status', methods: ['POST'])]
    public function updateStatus(
        Application $application,
        Request $request,
        CurrentCompany $currentCompany,
        ApplicationWorkflow $workflow
    ): Response {
        $this->assertCompanyOwnsApplication($application, $currentCompany);

        $tokenId = 'company_application_status_'.$application->getId();
        if (!$this->isCsrfTokenValid($tokenId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid security token.');
        }

        $newStatus = $request->request->getString('status');
        if (!in_array($newStatus, [Application::STATUS_SHORTLISTED, Application::STATUS_ACCEPTED, Application::STATUS_REJECTED], true)) {
            throw $this->createNotFoundException('This status cannot be selected by a company representative.');
        }

        $actor = $this->getUser();
        if (!$actor instanceof User) {
            throw $this->createAccessDeniedException();
        }

        try {
            $workflow->transition($application, $newStatus, $actor);
            $this->addFlash('success', 'Application status updated. The student has been notified.');
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('company_applications');
    }

    #[Route('/{id<\d+>}/download/{type}', name: 'company_application_download', requirements: ['type' => 'cv|letter'], methods: ['GET'])]
    public function download(
        Application $application,
        string $type,
        CurrentCompany $currentCompany,
        FileStorage $storage
    ): Response {
        $this->assertCompanyOwnsApplication($application, $currentCompany);

        $relativePath = $type === 'cv'
            ? $application->getCvPath()
            : $application->getCoverLetterPath();

        if ($relativePath === null) {
            throw $this->createNotFoundException('The requested document is not available.');
        }

        $response = new BinaryFileResponse($storage->privatePath($relativePath));
        $response->headers->set('Content-Type', 'application/pdf');
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $type === 'cv' ? 'student-cv.pdf' : 'motivation-letter.pdf'
        );

        return $response;
    }

    private function assertCompanyOwnsApplication(Application $application, CurrentCompany $currentCompany): void
    {
        $company = $currentCompany->get();
        $offerCompany = $application->getInternshipOffer()?->getCompany();

        if ($company === null || $offerCompany?->getId() === null || $company->getId() !== $offerCompany->getId()) {
            throw $this->createNotFoundException();
        }
    }
}
