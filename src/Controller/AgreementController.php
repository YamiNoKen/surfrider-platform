<?php

namespace App\Controller;

use App\Entity\AcademicSupervisor;
use App\Entity\Application;
use App\Entity\InternshipAgreement;
use App\Entity\User;
use App\Repository\ApplicationRepository;
use App\Repository\InternshipAgreementRepository;
use App\Service\InternshipAgreementService;
use App\Service\PdfStorageService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AgreementController extends AbstractController
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/var/uploads')]
        private readonly string $storageDirectory
    ) {}



    #[Route('/supervisor/agreements', name: 'app_supervisor_agreements', methods: ['GET'])]
    #[IsGranted('ROLE_SUPERVISOR')]
    public function supervisorQueue(ApplicationRepository $applications): Response
    {
        return $this->render('agreement/supervisor_queue.html.twig', [
            'applications' => $applications->findAcceptedWithoutAgreement(),
        ]);
    }

    #[Route('/supervisor/applications/{id}/agreement', name: 'app_supervisor_agreement_generate', methods: ['POST'])]
    #[IsGranted('ROLE_SUPERVISOR')]
    public function generate(
        int $id,
        Request $request,
        ApplicationRepository $applications,
        InternshipAgreementService $agreementService,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrf
    ): Response {
        $application = $applications->find($id);
        $supervisor = $this->getUser();
        if (!$application instanceof Application || !$supervisor instanceof AcademicSupervisor) {
            throw $this->createNotFoundException();
        }

        if (!$csrf->isTokenValid(new CsrfToken('agreement_generate_'.$id, (string) $request->request->get('_token')))) {
            throw $this->createAccessDeniedException('Invalid form token.');
        }

        $agreementService->generate($application, $supervisor);
        $entityManager->flush();
        $this->addFlash('success', 'The internship agreement PDF has been generated and the student has been notified.');

        return $this->redirectToRoute('app_home');
    }


    #[Route('/student/agreements', name: 'app_student_agreements', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function mine(): Response
    {
        $student = $this->getUser();
        if (!$student instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $agreements = [];
        $profile = $student->getStudentProfile();
        if ($profile !== null) {
            foreach ($profile->getApplications() as $application) {
                if ($application->getInternshipAgreement() !== null) {
                    $agreements[] = $application->getInternshipAgreement();
                }
            }
        }

        usort($agreements, static fn (InternshipAgreement $a, InternshipAgreement $b): int =>
            ($b->getId() ?? 0) <=> ($a->getId() ?? 0)
        );

        return $this->render('agreement/mine.html.twig', ['agreements' => $agreements]);
    }

    #[Route('/student/agreements/{id}/sign', name: 'app_student_agreement_sign', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_STUDENT')]
    public function sign(
        int $id,
        Request $request,
        InternshipAgreementRepository $agreements,
        InternshipAgreementService $agreementService,
        PdfStorageService $storage,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrf
    ): Response {
        $agreement = $agreements->find($id);
        $student = $this->getUser();
        if (!$agreement instanceof InternshipAgreement || !$student instanceof User) {
            throw $this->createNotFoundException();
        }

        $owner = $agreement->getApplication()?->getStudentProfile()?->getUser();
        if ($owner === null || $owner->getId() === null || $student->getId() === null || $owner->getId() !== $student->getId()) {
            throw $this->createAccessDeniedException();
        }
        if ($agreement->getStatus() !== InternshipAgreement::STATUS_PENDING) {
            throw $this->createNotFoundException('This agreement is not awaiting a signature.');
        }

        if ($request->isMethod('POST')) {
            if (!$csrf->isTokenValid(new CsrfToken('agreement_sign_'.$id, (string) $request->request->get('_token')))) {
                $this->addFlash('error', 'The form expired. Please try again.');
            } else {
                try {
                    $uploadedFile = $request->files->get('signed_agreement');
                    if (!$uploadedFile instanceof UploadedFile) {
                        throw new \InvalidArgumentException('Choose the signed PDF before submitting.');
                    }

                    $storedPath = $storage->store($uploadedFile, 'agreements_signed');
                    $agreementService->sign($agreement, $student, $storedPath);
                    $entityManager->flush();
                    $this->addFlash('success', 'Your signed agreement has been uploaded.');
                    return $this->redirectToRoute('app_home');
                } catch (\DomainException | \InvalidArgumentException $exception) {
                    $this->addFlash('error', $exception->getMessage());
                }
            }
        }

        return $this->render('agreement/sign.html.twig', [
            'agreement' => $agreement,
            'tokenId' => 'agreement_sign_'.$id,
        ]);
    }

    #[Route('/student/agreements/{id}/download', name: 'app_student_agreement_download', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function download(int $id, InternshipAgreementRepository $agreements): Response
    {
        $agreement = $agreements->find($id);
        $student = $this->getUser();
        if (!$agreement instanceof InternshipAgreement || !$student instanceof User) {
            throw $this->createNotFoundException();
        }

        $owner = $agreement->getApplication()?->getStudentProfile()?->getUser();
        if ($owner === null || $owner->getId() === null || $student->getId() === null || $owner->getId() !== $student->getId()) {
            throw $this->createAccessDeniedException();
        }

        $relativePath = $agreement->getFilePath();
        $root = realpath($this->storageDirectory);
        $file = $relativePath !== null ? realpath($this->storageDirectory.'/'.$relativePath) : false;
        if ($root === false || $file === false || !str_starts_with($file, $root.DIRECTORY_SEPARATOR) || !is_file($file)) {
            throw $this->createNotFoundException('The agreement PDF is not available.');
        }

        return $this->file($file, basename($file), ResponseHeaderBag::DISPOSITION_ATTACHMENT);
    }
}
