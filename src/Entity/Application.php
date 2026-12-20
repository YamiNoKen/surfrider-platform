<?php

namespace App\Entity;

use App\Repository\ApplicationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ApplicationRepository::class)]
#[ORM\Table(name: 'application')]
#[ORM\UniqueConstraint(name: 'UNIQ_APPLICATION_STUDENT_OFFER', columns: ['student_profile_id', 'internship_offer_id'])]
#[ORM\Index(name: 'IDX_APPLICATION_STATUS', columns: ['status'])]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['studentProfile', 'internshipOffer'], message: 'You have already applied to this offer.', errorPath: 'internshipOffer')]
class Application
{
    public const STATUS_SUBMITTED = 'submitted';
    /** Legacy alias retained for existing workflow code. */
    public const STATUS_PENDING = self::STATUS_SUBMITTED;
    public const STATUS_SHORTLISTED = 'shortlisted';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_WITHDRAWN = 'withdrawn';

    public const STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_SHORTLISTED,
        self::STATUS_ACCEPTED,
        self::STATUS_REJECTED,
        self::STATUS_WITHDRAWN,
    ];

    public const TRANSITIONS = [
        self::STATUS_SUBMITTED => [self::STATUS_SHORTLISTED, self::STATUS_ACCEPTED, self::STATUS_REJECTED, self::STATUS_WITHDRAWN],
        self::STATUS_SHORTLISTED => [self::STATUS_ACCEPTED, self::STATUS_REJECTED, self::STATUS_WITHDRAWN],
        self::STATUS_ACCEPTED => [self::STATUS_WITHDRAWN],
        self::STATUS_REJECTED => [],
        self::STATUS_WITHDRAWN => [],
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'applications', targetEntity: StudentProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?StudentProfile $studentProfile = null;

    #[ORM\ManyToOne(targetEntity: InternshipOffer::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?InternshipOffer $internshipOffer = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::STATUSES)]
    private string $status = self::STATUS_SUBMITTED;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $message = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $cvPath = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'A motivation letter is required to submit an application.')]
    private ?string $letterPath = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToOne(mappedBy: 'application', targetEntity: InternshipAgreement::class)]
    private ?InternshipAgreement $internshipAgreement = null;

    #[ORM\PrePersist]
    public function onCreate(): void
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getStudentProfile(): ?StudentProfile { return $this->studentProfile; }
    public function setStudentProfile(?StudentProfile $studentProfile): static { $this->studentProfile = $studentProfile; return $this; }
    public function getInternshipOffer(): ?InternshipOffer { return $this->internshipOffer; }
    public function setInternshipOffer(?InternshipOffer $internshipOffer): static { $this->internshipOffer = $internshipOffer; return $this; }
    public function getStatus(): string { return $this->status; }

    public function setStatus(string $status): static
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Invalid application status.');
        }
        $this->status = $status;
        return $this;
    }

    public function getMessage(): ?string { return $this->message; }
    public function setMessage(?string $message): static { $this->message = $message; return $this; }
    public function getCvPath(): ?string { return $this->cvPath; }
    public function setCvPath(?string $cvPath): static { $this->cvPath = $cvPath; return $this; }
    public function getLetterPath(): ?string { return $this->letterPath; }
    public function setLetterPath(?string $letterPath): static { $this->letterPath = $letterPath; return $this; }
    /** Backward-compatible accessor names used by the teammate's upload form. */
    public function getCoverLetterPath(): ?string { return $this->letterPath; }
    public function setCoverLetterPath(?string $path): static { $this->letterPath = $path; return $this; }
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function getSubmittedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function getInternshipAgreement(): ?InternshipAgreement { return $this->internshipAgreement; }
    public function setInternshipAgreement(?InternshipAgreement $agreement): static { $this->internshipAgreement = $agreement; return $this; }

    public function canTransitionTo(string $newStatus): bool
    {
        return in_array($newStatus, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function canBeWithdrawn(): bool
    {
        return $this->canTransitionTo(self::STATUS_WITHDRAWN);
    }
}
