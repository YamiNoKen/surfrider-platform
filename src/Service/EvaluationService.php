<?php

namespace App\Service;

use App\Entity\AcademicSupervisor;
use App\Entity\CompanyRepresentative;
use App\Entity\Evaluation;
use App\Entity\InternshipAgreement;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class EvaluationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ActivityLogService $activityLog,
        private readonly NotificationService $notifications
    ) {}

    /** Submit an evaluation as the assigned academic supervisor or the relevant company representative. */
    public function submit(
        InternshipAgreement $agreement,
        User $author,
        string $type,
        int $score,
        ?string $comments = null,
        ?string $reportPath = null
    ): Evaluation {
        if (!in_array($type, Evaluation::TYPES, true)) {
            throw new \InvalidArgumentException('Evaluation type must be academic or company.');
        }
        if ($score < 0 || $score > 100) {
            throw new \InvalidArgumentException('Evaluation score must be between 0 and 100.');
        }

        if ($agreement->getStatus() !== InternshipAgreement::STATUS_SIGNED) {
            throw new \DomainException('Evaluations can only be submitted after the agreement is signed.');
        }

        $application = $agreement->getApplication();
        $company = $application?->getInternshipOffer()?->getCompany();

        if ($type === Evaluation::TYPE_ACADEMIC) {
            if (!$author instanceof AcademicSupervisor
                || $author->getId() === null
                || $agreement->getSupervisor()?->getId() !== $author->getId()) {
                throw new \DomainException('Only the assigned academic supervisor can submit the academic evaluation.');
            }
        } elseif (!$author instanceof CompanyRepresentative
            || $company === null
            || $author->getId() === null
            || $author->getCompany()?->getId() === null
            || $author->getCompany()?->getId() !== $company->getId()) {
            throw new \DomainException('Only a representative of the internship company can submit the company evaluation.');
        }

        foreach ($agreement->getEvaluations() as $existingEvaluation) {
            if ($existingEvaluation->getType() === $type) {
                throw new \DomainException('An evaluation of this type already exists for this agreement.');
            }
        }

        $evaluation = (new Evaluation())
            ->setInternshipAgreement($agreement)
            ->setAuthor($author)
            ->setType($type)
            ->setScore($score)
            ->setComments($comments)
            ->setReportPath($reportPath);

        $agreement->addEvaluation($evaluation);
        $author->addEvaluation($evaluation);
        $this->entityManager->persist($evaluation);
        $this->activityLog->record($author, 'evaluation.submitted', 'Evaluation', null, ['agreement_id' => $agreement->getId(), 'type' => $type]);
        $student = $agreement->getApplication()?->getStudentProfile()?->getUser();
        if ($student !== null) {
            $label = $type === Evaluation::TYPE_COMPANY ? 'company' : 'academic';
            $this->notifications->notify($student, sprintf('Your %s internship evaluation is available.', $label));
        }

        return $evaluation;
    }

    /** Edit an evaluation without allowing its author, agreement, or type to be changed. */
    public function update(
        Evaluation $evaluation,
        User $author,
        int $score,
        ?string $comments = null,
        ?string $reportPath = null
    ): Evaluation {
        if ($author->getId() === null || $evaluation->getAuthor()?->getId() !== $author->getId()) {
            throw new \DomainException('Only the author can edit this evaluation.');
        }
        if ($score < 0 || $score > 100) {
            throw new \InvalidArgumentException('Evaluation score must be between 0 and 100.');
        }

        $evaluation
            ->setScore($score)
            ->setComments($comments);
        if ($reportPath !== null) {
            $evaluation->setReportPath($reportPath);
        }

        $this->activityLog->record($author, 'evaluation.updated', 'Evaluation', $evaluation->getId());

        return $evaluation;
    }
}
