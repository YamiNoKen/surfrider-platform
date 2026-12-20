<?php

namespace App\Controller;

use App\Entity\StudentProfile;
use App\Form\StudentProfileType;
use App\Repository\StudentProfileRepository;
use App\Service\CurrentStudentProvider;
use App\Service\FileStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

class StudentProfileController extends AbstractController
{
    public function __construct(
        private readonly CurrentStudentProvider $current,
        private readonly StudentProfileRepository $profiles,
        private readonly FileStorage $storage,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Shows the saved profile read-only. Editing happens only when the student asks for it
     * (?edit=1), or when the profile is being created for the first time.
     */
    #[Route('/student/profile', name: 'student_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request): Response
    {
        $profile = $this->current->get() ?? new StudentProfile();
        $isNew = $profile->getId() === null;

        $form = $this->createForm(StudentProfileType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photo = $form->get('photoFile')->getData();
            if ($photo !== null) {
                $this->storage->remove($profile->getPhotoPath(), true);
                $profile->setPhotoPath($this->storage->storePhoto($photo));
            }

            $cv = $form->get('cvFile')->getData();
            if ($cv !== null) {
                $this->storage->remove($profile->getCvPath());
                $profile->setCvPath($this->storage->storePdf($cv, 'students/cv'));
            }

            $this->em->persist($profile);
            $this->em->flush();
            $this->current->set($profile);

            $this->addFlash('success', $isNew ? 'Your profile has been created.' : 'Your profile has been updated.');

            // Back to the read-only view after saving.
            return $this->redirectToRoute('student_profile');
        }

        // Stay in edit mode while creating a profile, after a failed save, or when the student clicked Edit.
        $editing = $isNew || $request->isMethod('POST') || $request->query->getBoolean('edit');

        return $this->render('student/profile.html.twig', [
            'form' => $form,
            'profile' => $profile,
            'editing' => $editing,
            'others' => $this->profiles->findBy([], ['lastName' => 'ASC']),
        ]);
    }

    /** DEV ONLY: pick which student you are (replaces login until Member 3 delivers it). */
    #[Route('/student/use/{id}', name: 'student_use', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function use(StudentProfile $profile, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('use_student' . $profile->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('student_profile');
        }

        $this->current->set($profile);
        $this->addFlash('info', 'You are now using the profile of ' . $profile->getFullName() . '.');

        return $this->redirectToRoute('application_mine');
    }

    #[Route('/student/cv', name: 'student_cv', methods: ['GET'])]
    public function cv(): Response
    {
        $profile = $this->current->get();
        if ($profile === null || $profile->getCvPath() === null) {
            throw $this->createNotFoundException();
        }

        $response = new BinaryFileResponse($this->storage->privatePath($profile->getCvPath()));
        $response->headers->set('Content-Type', 'application/pdf');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, 'cv.pdf');

        return $response;
    }
}
