<?php

namespace App\Entity;

use App\Repository\InternshipAgreementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: InternshipAgreementRepository::class)]
#[ORM\Table(name: 'internship_agreement')]
#[ORM\HasLifecycleCallbacks]
class InternshipAgreement
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_SIGNED = 'signed';
    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_PENDING, self::STATUS_SIGNED];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::STATUSES)]
    private string $status = self::STATUS_DRAFT;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $filePath = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $signedAt = null;

    #[ORM\ManyToOne(inversedBy: 'agreements', targetEntity: AcademicSupervisor::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?AcademicSupervisor $supervisor = null;

    #[ORM\OneToOne(inversedBy: 'internshipAgreement', targetEntity: Application::class)]
    #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
    private ?Application $application = null;

    #[ORM\OneToMany(mappedBy: 'internshipAgreement', targetEntity: Evaluation::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $evaluations;

    public function __construct() { $this->evaluations = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Invalid agreement status.');
        }
        if ($status === self::STATUS_SIGNED) {
            throw new \LogicException('Use sign() to mark an agreement as signed.');
        }
        if ($this->status !== self::STATUS_DRAFT || $status !== self::STATUS_PENDING) {
            throw new \LogicException('An agreement can only move from draft to pending through this method.');
        }

        $this->status = $status;
        return $this;
    }
    public function getFilePath(): ?string { return $this->filePath; }
    public function setFilePath(?string $filePath): static { $this->filePath = $filePath; return $this; }
    public function getSignedAt(): ?\DateTimeImmutable { return $this->signedAt; }
    public function getSupervisor(): ?AcademicSupervisor { return $this->supervisor; }
    public function setSupervisor(?AcademicSupervisor $supervisor): static { $this->supervisor = $supervisor; return $this; }
    public function getApplication(): ?Application { return $this->application; }
    public function setApplication(?Application $application): static
    {
        $this->application = $application;
        if ($application !== null && $application->getInternshipAgreement() !== $this) {
            $application->setInternshipAgreement($this);
        }
        return $this;
    }
    /** @return Collection<int, Evaluation> */
    public function getEvaluations(): Collection { return $this->evaluations; }
    public function addEvaluation(Evaluation $evaluation): static
    {
        if (!$this->evaluations->contains($evaluation)) {
            $this->evaluations->add($evaluation);
            $evaluation->setInternshipAgreement($this);
        }
        return $this;
    }
    public function sign(): static
    {
        if ($this->status !== self::STATUS_PENDING) {
            throw new \LogicException('Only a pending agreement can be signed.');
        }
        $this->status = self::STATUS_SIGNED;
        $this->signedAt = new \DateTimeImmutable();
        return $this;
    }
}
