<?php

namespace App\Service;

use App\Entity\Application;
use App\Entity\InternshipOffer;
use App\Entity\StudentProfile;
use App\Repository\ApplicationRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

class ApplicationWorkflow
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ApplicationRepository $applications,
        private readonly NotificationService $notifications
    ) {}

    public function apply(
        StudentProfile $student,
        InternshipOffer $offer,
        ?string $message = null,
        ?string $cvPath = null,
        ?string $coverLetterPath = null
    ): Application {
        if ($offer->getStatus() !== InternshipOffer::STATUS_PUBLISHED) {
            throw new \DomainException('This offer is not open for applications.');
        }
        $user = $student->getUser();
        if ($user === null) {
            throw new \DomainException('The student profile must belong to a user account.');
        }

        $application = $this->applications->findOneBy([
            'studentProfile' => $student,
            'internshipOffer' => $offer,
        ]);

        if ($application !== null) {
            if (!$application->canReapply()) {
                throw new \DomainException('You have already applied to this offer.');
            }
            $application->reapply($message, $cvPath, $coverLetterPath);
            $notificationMessage = sprintf('Your application to "%s" has been sent again.', $offer->getTitle());
        } else {
            $application = (new Application())
                ->setStudentProfile($student)
                ->setInternshipOffer($offer)
                ->setMessage($message)
                ->setCvPath($cvPath)
                ->setCoverLetterPath($coverLetterPath);
            $this->em->persist($application);
            $notificationMessage = sprintf('Your application to "%s" has been sent.', $offer->getTitle());
        }

        $this->notifications->notify($user, $notificationMessage);

        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            throw new \DomainException('You have already applied to this offer.');
        }

        return $application;
    }

    public function transition(Application $application, string $newStatus): void
    {
        if (!in_array($newStatus, Application::STATUSES, true)) {
            throw new \DomainException(sprintf('Unknown status "%s".', $newStatus));
        }
        if (!$application->canTransitionTo($newStatus)) {
            throw new \DomainException(sprintf(
                'Cannot change an application from "%s" to "%s".',
                $application->getStatus(),
                $newStatus
            ));
        }

        $application->setStatus($newStatus);
        $student = $application->getStudentProfile();
        $user = $student?->getUser();
        if ($user !== null) {
            $title = $application->getInternshipOffer()->getTitle();
            $text = match ($newStatus) {
                Application::STATUS_ACCEPTED => sprintf('Good news! Your application to "%s" was accepted.', $title),
                Application::STATUS_REJECTED => sprintf('Your application to "%s" was not retained.', $title),
                Application::STATUS_WITHDRAWN => sprintf('Your application to "%s" was withdrawn.', $title),
                default => sprintf('Your application to "%s" is now %s.', $title, $newStatus),
            };
            $this->notifications->notify($user, $text);
        }
        $this->em->flush();
    }

    public function withdraw(Application $application): void
    {
        $this->transition($application, Application::STATUS_WITHDRAWN);
    }
}
