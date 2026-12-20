<?php

namespace App\Controller;

use App\Entity\StudentProfile;
use App\Entity\User;
use App\Form\StudentProfileType;
use App\Service\ActivityLogService;
use App\Service\CurrentStudentProvider;
use App\Service\FileStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_STUDENT')]
class StudentProfileController extends AbstractController
{
    public function __construct(
        private readonly CurrentStudentProvider $current,
        private readonly FileStorage $storage,
        private readonly EntityManagerInterface $em,
        private readonly ActivityLogService $activityLog,
    ) {}

    #[Route('/student/profile', name: 'student_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$user->hasRole(User::ROLE_STUDENT)) {
            throw $this->createAccessDeniedException();
        }

        $profile = $this->current->get();
        $isNew = $profile === null;
        if ($isNew) {
            $profile = (new StudentProfile())->setUser($user);
        }

        $form = $this->createForm(StudentProfileType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted()
            && $form->get('cvFile')->getData() === null
            && $profile->getCvPath() === null) {
            $form->get('cvFile')->addError(new FormError('Upload your default CV (PDF) to complete your profile.'));
        }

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

            $profile->setUser($user);
            $this->em->persist($profile);
            $this->em->flush();

            $this->activityLog->record(
                $user,
                $isNew ? 'student_profile.created' : 'student_profile.updated',
                'StudentProfile',
                $profile->getId()
            );
            $this->em->flush();

            $this->addFlash('success', $isNew ? 'Your profile has been created.' : 'Your profile has been updated.');
            return $this->redirectToRoute('student_profile');
        }

        $editing = $isNew || $request->isMethod('POST') || $request->query->getBoolean('edit');

        return $this->render('student/profile.html.twig', [
            'form' => $form,
            'profile' => $profile,
            'editing' => $editing,
        ]);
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
