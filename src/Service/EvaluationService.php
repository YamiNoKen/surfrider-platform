<?php

namespace App\Service;

use App\Entity\AcademicSupervisor;
use App\Entity\Evaluation;
use App\Entity\InternshipAgreement;
use Doctrine\ORM\EntityManagerInterface;

class EvaluationService
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    /** Submit either an academic or a company evaluation by an academic supervisor. */
    public function submit(
        InternshipAgreement $agreement,
        AcademicSupervisor $supervisor,
        string $type,
        int $score,
        ?string $comments = null,
        ?string $reportPath = null
    ): Evaluation {
        if ($agreement->getSupervisor()?->getId() !== $supervisor->getId()) {
            throw new \DomainException('Only the assigned academic supervisor can submit this evaluation.');
        }
        if (!in_array($type, Evaluation::TYPES, true)) {
            throw new \InvalidArgumentException('Evaluation type must be academic or company.');
        }
        if ($score < 0 || $score > 100) {
            throw new \InvalidArgumentException('Evaluation score must be between 0 and 100.');
        }

        $evaluation = (new Evaluation())
            ->setInternshipAgreement($agreement)
            ->setType($type)
            ->setScore($score)
            ->setComments($comments)
            ->setReportPath($reportPath);

        $agreement->addEvaluation($evaluation);
        $this->entityManager->persist($evaluation);

        return $evaluation;
    }
}
