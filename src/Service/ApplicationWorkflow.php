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
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * Sends an application. A student has at most one application per offer:
     * - no earlier application: a new one is created;
     * - earlier application rejected: the same record is sent again;
     * - earlier application pending, accepted or withdrawn: refused, with its status.
     *
     * @throws \DomainException when a business rule is violated
     */
    public function apply(
        StudentProfile $student,
        InternshipOffer $offer,
        ?string $message = null,
        ?string $cvPath = null,
        ?string $coverLetterPath = null,
    ): Application {
        if ($offer->getStatus() !== InternshipOffer::STATUS_PUBLISHED) {
            throw new \DomainException('This offer is not open for applications.');
        }

        $existing = $this->applications->findOneBy(['studentProfile' => $student, 'internshipOffer' => $offer]);

        if ($existing !== null) {
            if (!$existing->canReapply()) {
                throw new \DomainException(sprintf(
                    'You already applied to this offer. Its status is "%s".',
                    $existing->getStatus()
                ));
            }

            $application = $existing->reapply($message, $cvPath, $coverLetterPath);
            $text = sprintf('Your new application to "%s" has been sent.', $offer->getTitle());
        } else {
            $application = (new Application())
                ->setStudentProfile($student)
                ->setInternshipOffer($offer)
                ->setMessage($message)
                ->setCvPath($cvPath)
                ->setCoverLetterPath($coverLetterPath);

            $this->em->persist($application);
            $text = sprintf('Your application to "%s" has been sent.', $offer->getTitle());
        }

        $this->notifications->notify($student, $text);

        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            // Two simultaneous requests: the database constraint is the final guard.
            throw new \DomainException('You already applied to this offer.');
        }

        return $application;
    }

    /** @throws \DomainException when the transition is not allowed */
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

        $title = $application->getInternshipOffer()->getTitle();
        $text = match ($newStatus) {
            Application::STATUS_ACCEPTED => sprintf('Good news! Your application to "%s" was accepted.', $title),
            Application::STATUS_REJECTED => sprintf('Your application to "%s" was not retained.', $title),
            Application::STATUS_WITHDRAWN => sprintf('You withdrew your application to "%s".', $title),
            default => sprintf('Your application to "%s" is now %s.', $title, $newStatus),
        };
        $this->notifications->notify($application->getStudentProfile(), $text);

        $this->em->flush();
    }

    public function withdraw(Application $application): void
    {
        $this->transition($application, Application::STATUS_WITHDRAWN);
    }
}
