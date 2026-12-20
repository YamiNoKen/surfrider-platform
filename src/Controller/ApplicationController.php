<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\InternshipOffer;
use App\Form\ApplicationType;
use App\Repository\ApplicationRepository;
use App\Service\ApplicationWorkflow;
use App\Service\CurrentStudentProvider;
use App\Service\FileStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

class ApplicationController extends AbstractController
{
    private const PER_PAGE = 5;

    public function __construct(
        private readonly CurrentStudentProvider $current,
        private readonly ApplicationRepository $applications,
        private readonly ApplicationWorkflow $workflow,
        private readonly FileStorage $storage,
    ) {
    }

    /** Apply to an offer (GET = form, POST = submit). */
    #[Route('/offers/{id}/apply', name: 'application_apply', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function apply(InternshipOffer $offer, Request $request): Response
    {
        $student = $this->current->get();
        if ($student === null) {
            $this->addFlash('info', 'Create your student profile before applying.');
            return $this->redirectToRoute('student_profile');
        }

        if ($offer->getStatus() !== InternshipOffer::STATUS_PUBLISHED) {
            $this->addFlash('error', 'This offer is not open for applications.');
            return $this->redirectToRoute('offer_index');
        }

        if ($this->applications->hasApplied($student, $offer)) {
            $this->addFlash('error', 'You have already applied to this offer.');
            return $this->redirectToRoute('application_mine');
        }

        $form = $this->createForm(ApplicationType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cvFile = $form->get('cvFile')->getData();
            $letterFile = $form->get('letterFile')->getData();

            if ($cvFile === null && $student->getCvPath() === null) {
                $form->get('cvFile')->addError(new FormError('Please upload a CV or add one to your profile.'));
            } else {
                $cvPath = null;
                $letterPath = null;
                try {
                    $cvPath = $cvFile !== null
                        ? $this->storage->storePdf($cvFile, 'applications/cv')
                        : $this->storage->duplicate($student->getCvPath(), 'applications/cv');
                    $letterPath = $letterFile !== null
                        ? $this->storage->storePdf($letterFile, 'applications/letters')
                        : null;

                    $this->workflow->apply($student, $offer, $form->get('message')->getData(), $cvPath, $letterPath);
                } catch (\DomainException $e) {
                    $this->storage->remove($cvPath);
                    $this->storage->remove($letterPath);
                    $this->addFlash('error', $e->getMessage());

                    return $this->redirectToRoute('offer_show', ['id' => $offer->getId()]);
                }

                $this->addFlash('success', 'Your application has been sent.');

                return $this->redirectToRoute('application_mine');
            }
        }

        return $this->render('application/apply.html.twig', [
            'form' => $form,
            'offer' => $offer,
            'student' => $student,
        ]);
    }

    /** My applications, filtered by status, paginated. */
    #[Route('/my-applications', name: 'application_mine', methods: ['GET'])]
    public function mine(Request $request): Response
    {
        $student = $this->current->get();
        if ($student === null) {
            $this->addFlash('info', 'Create your student profile first.');
            return $this->redirectToRoute('student_profile');
        }

        $status = $request->query->getString('status');
        if (!in_array($status, Application::STATUSES, true)) {
            $status = null;
        }
        $page = max(1, $request->query->getInt('page', 1));

        $paginator = $this->applications->paginateForStudent($student, $status, $page, self::PER_PAGE);
        $total = count($paginator);

        return $this->render('application/mine.html.twig', [
            'applications' => $paginator,
            'total' => $total,
            'status' => $status,
            'statuses' => Application::STATUSES,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            'student' => $student,
        ]);
    }

    #[Route('/applications/{id}/withdraw', name: 'application_withdraw', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function withdraw(Application $application, Request $request): Response
    {
        $student = $this->current->get();
        if ($student === null || $application->getStudentProfile() !== $student) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('withdraw' . $application->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('application_mine');
        }

        try {
            $this->workflow->withdraw($application);
            $this->addFlash('success', 'Your application has been withdrawn.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('application_mine');
    }

    /** Secure download of a private PDF (owner only). */
    #[Route('/applications/{id}/download/{type}', name: 'application_download', requirements: ['id' => '\d+', 'type' => 'cv|letter'], methods: ['GET'])]
    public function download(Application $application, string $type): Response
    {
        $student = $this->current->get();
        if ($student === null || $application->getStudentProfile() !== $student) {
            throw $this->createNotFoundException();
        }

        $relative = $type === 'cv' ? $application->getCvPath() : $application->getCoverLetterPath();
        if ($relative === null) {
            throw $this->createNotFoundException();
        }

        $response = new BinaryFileResponse($this->storage->privatePath($relative));
        $response->headers->set('Content-Type', 'application/pdf');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $type . '.pdf');

        return $response;
    }
}