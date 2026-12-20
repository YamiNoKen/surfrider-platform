<?php

namespace App\Entity;

use App\Repository\EvaluationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EvaluationRepository::class)]
#[ORM\Table(name: 'evaluation', uniqueConstraints: [new ORM\UniqueConstraint(name: 'UNIQ_EVALUATION_AGREEMENT_TYPE', columns: ['internship_agreement_id', 'type'])])]
#[ORM\HasLifecycleCallbacks]
class Evaluation
{
    public const TYPE_COMPANY = 'company';
    public const TYPE_ACADEMIC = 'academic';
    public const TYPES = [self::TYPE_COMPANY, self::TYPE_ACADEMIC];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::TYPES)]
    private string $type = self::TYPE_ACADEMIC;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 100)]
    private ?int $score = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comments = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $reportPath = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $submittedAt = null;

    #[ORM\ManyToOne(inversedBy: 'evaluations', targetEntity: InternshipAgreement::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?InternshipAgreement $internshipAgreement = null;

    #[ORM\ManyToOne(inversedBy: 'evaluations', targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?User $author = null;

    #[ORM\PrePersist]
    public function onCreate(): void { $this->submittedAt = new \DateTimeImmutable(); }
    public function getId(): ?int { return $this->id; }
    public function getType(): string { return $this->type; }
    public function setType(string $type): static
    {
        if (!in_array($type, self::TYPES, true)) { throw new \InvalidArgumentException('Invalid evaluation type.'); }
        $this->type = $type;
        return $this;
    }
    public function getScore(): ?int { return $this->score; }
    public function setScore(?int $score): static { $this->score = $score; return $this; }
    public function getComments(): ?string { return $this->comments; }
    public function setComments(?string $comments): static { $this->comments = $comments; return $this; }
    public function getReportPath(): ?string { return $this->reportPath; }
    public function setReportPath(?string $reportPath): static { $this->reportPath = $reportPath; return $this; }
    public function getSubmittedAt(): ?\DateTimeImmutable { return $this->submittedAt; }
    public function getInternshipAgreement(): ?InternshipAgreement { return $this->internshipAgreement; }
    public function setInternshipAgreement(?InternshipAgreement $agreement): static { $this->internshipAgreement = $agreement; return $this; }
    public function getAuthor(): ?User { return $this->author; }
    public function setAuthor(?User $author): static { $this->author = $author; return $this; }
}
