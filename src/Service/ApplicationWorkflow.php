<?php

namespace App\Service;

use App\Entity\Application;
use App\Entity\InternshipOffer;
use App\Entity\StudentProfile;
use App\Entity\User;
use App\Repository\ApplicationRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

class ApplicationWorkflow
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ApplicationRepository $applications,
        private readonly NotificationService $notifications,
        private readonly ActivityLogService $activityLog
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

        if (trim((string) $student->getStudentNumber()) === ''
            || trim((string) $student->getProgram()) === ''
            || trim((string) $student->getPromotion()) === '') {
            throw new \DomainException('Complete your student number, program and promotion before applying.');
        }

        $cvPath ??= $student->getCvPath();
        if (trim((string) $cvPath) === '') {
            throw new \DomainException('Upload a CV to your student profile before applying.');
        }
        if (trim((string) $coverLetterPath) === '') {
            throw new \DomainException('Upload a motivation letter (PDF) before applying.');
        }

        $application = $this->applications->findOneBy([
            'studentProfile' => $student,
            'internshipOffer' => $offer,
        ]);

        $isResubmission = $application !== null;
        if ($application !== null) {
            if (!$application->canReapply()) {
                throw new \DomainException('You have already applied to this offer.');
            }

            $application->reapply($message, $cvPath, $coverLetterPath);
        } else {
            $application = (new Application())
                ->setStudentProfile($student)
                ->setInternshipOffer($offer)
                ->setMessage($message)
                ->setCvPath($cvPath)
                ->setCoverLetterPath($coverLetterPath);

            $this->em->persist($application);
        }

        $this->notifications->notify(
            $user,
            sprintf('Your application to "%s" has been %s.', $offer->getTitle(), $isResubmission ? 'sent again' : 'sent')
        );

        foreach ($offer->getCompany()?->getRepresentatives() ?? [] as $representative) {
            $this->notifications->notify(
                $representative,
                sprintf('A student submitted an application for "%s".', $offer->getTitle())
            );
        }

        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            throw new \DomainException('You have already applied to this offer.');
        }

        $this->activityLog->record(
            $user,
            $isResubmission ? 'application.resubmitted' : 'application.submitted',
            'Application',
            $application->getId(),
            ['offer_id' => $offer->getId()]
        );
        $this->em->flush();

        return $application;
    }

    public function transition(Application $application, string $newStatus, ?User $actor = null): void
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

        $oldStatus = $application->getStatus();
        match ($newStatus) {
            Application::STATUS_SHORTLISTED => $application->shortlist(),
            Application::STATUS_ACCEPTED => $application->accept(),
            Application::STATUS_REJECTED => $application->reject(),
            Application::STATUS_WITHDRAWN => $application->withdraw(),
            default => throw new \DomainException(sprintf('Unsupported transition target "%s".', $newStatus)),
        };

        $student = $application->getStudentProfile()?->getUser();
        if ($student !== null) {
            $title = $application->getInternshipOffer()->getTitle();
            $text = match ($newStatus) {
                Application::STATUS_SHORTLISTED => sprintf('Your application to "%s" has been shortlisted.', $title),
                Application::STATUS_ACCEPTED => sprintf('Good news! Your application to "%s" was accepted.', $title),
                Application::STATUS_REJECTED => sprintf('Your application to "%s" was not retained.', $title),
                Application::STATUS_WITHDRAWN => sprintf('Your application to "%s" was withdrawn.', $title),
                default => sprintf('Your application to "%s" is now %s.', $title, $newStatus),
            };

            $this->notifications->notify($student, $text);
        }

        if ($actor !== null) {
            $this->activityLog->record($actor, 'application.status_changed', 'Application', $application->getId(), [
                'from' => $oldStatus,
                'to' => $newStatus,
            ]);
        }

        $this->em->flush();
    }

    public function withdraw(Application $application): void
    {
        $this->transition($application, Application::STATUS_WITHDRAWN, $application->getStudentProfile()?->getUser());
    }
}
