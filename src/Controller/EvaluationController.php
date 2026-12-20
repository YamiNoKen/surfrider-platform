<?php

namespace App\Controller;

use App\Entity\AcademicSupervisor;
use App\Entity\CompanyRepresentative;
use App\Entity\Evaluation;
use App\Entity\InternshipAgreement;
use App\Entity\User;
use App\Repository\EvaluationRepository;
use App\Repository\InternshipAgreementRepository;
use App\Service\EvaluationService;
use App\Service\PdfStorageService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class EvaluationController extends AbstractController
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/var/uploads')]
        private readonly string $storageDirectory
    ) {}



    #[Route('/student/evaluations', name: 'app_student_evaluations', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function mine(): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $evaluations = [];
        $profile = $user->getStudentProfile();
        if ($profile !== null) {
            foreach ($profile->getApplications() as $application) {
                $agreement = $application->getInternshipAgreement();
                if ($agreement !== null) {
                    foreach ($agreement->getEvaluations() as $evaluation) {
                        $evaluations[] = $evaluation;
                    }
                }
            }
        }

        usort($evaluations, static fn (Evaluation $a, Evaluation $b): int =>
            ($b->getSubmittedAt()?->getTimestamp() ?? 0) <=> ($a->getSubmittedAt()?->getTimestamp() ?? 0)
        );

        return $this->render('evaluation/mine.html.twig', ['evaluations' => $evaluations]);
    }

    #[Route('/evaluations/{id}/report', name: 'app_evaluation_report_download', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function downloadReport(int $id, EvaluationRepository $evaluationsRepository): Response
    {
        $evaluation = $evaluationsRepository->find($id);
        $user = $this->getUser();
        if (!$evaluation instanceof Evaluation || !$user instanceof User) {
            throw $this->createNotFoundException();
        }

        $student = $evaluation->getInternshipAgreement()?->getApplication()?->getStudentProfile()?->getUser();
        $isAuthor = $evaluation->getAuthor()?->getId() !== null
            && $evaluation->getAuthor()?->getId() === $user->getId();
        $isStudentOwner = $student?->getId() !== null && $student->getId() === $user->getId();
        if (!$isAuthor && !$isStudentOwner) {
            throw $this->createAccessDeniedException();
        }

        $relativePath = $evaluation->getReportPath();
        $root = realpath($this->storageDirectory);
        $file = $relativePath !== null ? realpath($this->storageDirectory.'/'.$relativePath) : false;
        if ($root === false || $file === false || !str_starts_with($file, $root.DIRECTORY_SEPARATOR) || !is_file($file)) {
            throw $this->createNotFoundException('The evaluation report is not available.');
        }

        return $this->file($file, basename($file), ResponseHeaderBag::DISPOSITION_ATTACHMENT);
    }

    #[Route('/supervisor/agreements/{id}/evaluation', name: 'app_supervisor_evaluation_submit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_SUPERVISOR')]
    public function submitAcademic(
        int $id,
        Request $request,
        InternshipAgreementRepository $agreements,
        EvaluationService $evaluations,
        PdfStorageService $storage,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrf
    ): Response {
        $agreement = $agreements->find($id);
        $author = $this->getUser();
        if (!$agreement instanceof InternshipAgreement || !$author instanceof AcademicSupervisor) {
            throw $this->createNotFoundException();
        }
        if ($agreement->getStatus() !== InternshipAgreement::STATUS_SIGNED
            || $agreement->getSupervisor()?->getId() !== $author->getId()) {
            throw $this->createAccessDeniedException();
        }

        return $this->submitForAgreement($request, $agreement, $author, Evaluation::TYPE_ACADEMIC, $evaluations, $storage, $entityManager, $csrf);
    }

    #[Route('/company/agreements/{id}/evaluation', name: 'app_company_evaluation_submit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_COMPANY')]
    public function submitCompany(
        int $id,
        Request $request,
        InternshipAgreementRepository $agreements,
        EvaluationService $evaluations,
        PdfStorageService $storage,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrf
    ): Response {
        $agreement = $agreements->find($id);
        $author = $this->getUser();
        if (!$agreement instanceof InternshipAgreement || !$author instanceof CompanyRepresentative) {
            throw $this->createNotFoundException();
        }
        $agreementCompany = $agreement->getApplication()?->getInternshipOffer()?->getCompany();
        if ($agreement->getStatus() !== InternshipAgreement::STATUS_SIGNED
            || $agreementCompany?->getId() === null
            || $author->getCompany()?->getId() !== $agreementCompany->getId()) {
            throw $this->createAccessDeniedException();
        }

        return $this->submitForAgreement($request, $agreement, $author, Evaluation::TYPE_COMPANY, $evaluations, $storage, $entityManager, $csrf);
    }

    #[Route('/evaluations/{id}/edit', name: 'app_evaluation_edit', methods: ['GET', 'POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function edit(
        int $id,
        Request $request,
        EvaluationRepository $evaluationsRepository,
        EvaluationService $evaluations,
        PdfStorageService $storage,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrf
    ): Response {
        $evaluation = $evaluationsRepository->find($id);
        $author = $this->getUser();
        if (!$evaluation instanceof Evaluation || !$author instanceof User) {
            throw $this->createNotFoundException();
        }
        if ($evaluation->getAuthor()?->getId() === null || $evaluation->getAuthor()?->getId() !== $author->getId()) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            if (!$csrf->isTokenValid(new CsrfToken('evaluation_edit_'.$id, (string) $request->request->get('_token')))) {
                $this->addFlash('error', 'The form expired. Please try again.');
            } else {
                try {
                    $score = filter_var($request->request->get('score'), FILTER_VALIDATE_INT);
                    if ($score === false) {
                        throw new \InvalidArgumentException('Enter a whole-number score.');
                    }
                    $reportFile = $request->files->get('report_pdf');
                    $reportPath = $reportFile instanceof UploadedFile ? $storage->store($reportFile, 'evaluation_reports') : null;
                    $evaluations->update($evaluation, $author, $score, (string) $request->request->get('comments'), $reportPath);
                    $entityManager->flush();
                    $this->addFlash('success', 'The evaluation has been updated.');
                    return $this->redirectToRoute('app_home');
                } catch (\DomainException | \InvalidArgumentException $exception) {
                    $this->addFlash('error', $exception->getMessage());
                }
            }
        }

        return $this->render('evaluation/form.html.twig', [
            'agreement' => $evaluation->getInternshipAgreement(),
            'evaluation' => $evaluation,
            'tokenId' => 'evaluation_edit_'.$id,
            'pageTitle' => 'Edit evaluation',
        ]);
    }

    private function submitForAgreement(
        Request $request,
        InternshipAgreement $agreement,
        User $author,
        string $type,
        EvaluationService $evaluations,
        PdfStorageService $storage,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrf
    ): Response {
        if ($request->isMethod('POST')) {
            if (!$csrf->isTokenValid(new CsrfToken('evaluation_submit_'.$agreement->getId().'_'.$type, (string) $request->request->get('_token')))) {
                $this->addFlash('error', 'The form expired. Please try again.');
            } else {
                try {
                    $score = filter_var($request->request->get('score'), FILTER_VALIDATE_INT);
                    if ($score === false) {
                        throw new \InvalidArgumentException('Enter a whole-number score.');
                    }
                    $reportFile = $request->files->get('report_pdf');
                    $reportPath = $reportFile instanceof UploadedFile ? $storage->store($reportFile, 'evaluation_reports') : null;
                    $evaluations->submit($agreement, $author, $type, $score, (string) $request->request->get('comments'), $reportPath);
                    $entityManager->flush();
                    $this->addFlash('success', 'The evaluation has been submitted.');
                    return $this->redirectToRoute('app_home');
                } catch (\DomainException | \InvalidArgumentException $exception) {
                    $this->addFlash('error', $exception->getMessage());
                }
            }
        }

        return $this->render('evaluation/form.html.twig', [
            'agreement' => $agreement,
            'evaluation' => null,
            'tokenId' => 'evaluation_submit_'.$agreement->getId().'_'.$type,
            'pageTitle' => $type === Evaluation::TYPE_COMPANY ? 'Company evaluation' : 'Academic evaluation',
        ]);
    }
}
