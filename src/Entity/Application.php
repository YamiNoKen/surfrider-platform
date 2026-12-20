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
    /** Kept as an alias so older code using STATUS_PENDING remains compatible. */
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
        self::STATUS_ACCEPTED => [],
        self::STATUS_REJECTED => [],
        self::STATUS_WITHDRAWN => [],
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'applications')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?StudentProfile $studentProfile = null;

    #[ORM\ManyToOne]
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

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $coverLetterPath = null;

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
    public function getCoverLetterPath(): ?string { return $this->coverLetterPath; }
    public function setCoverLetterPath(?string $coverLetterPath): static { $this->coverLetterPath = $coverLetterPath; return $this; }
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function getSubmittedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getInternshipAgreement(): ?InternshipAgreement { return $this->internshipAgreement; }

    public function setInternshipAgreement(?InternshipAgreement $agreement): static
    {
        $this->internshipAgreement = $agreement;
        if ($agreement !== null && $agreement->getApplication() !== $this) {
            $agreement->setApplication($this);
        }

        return $this;
    }

    public function canTransitionTo(string $newStatus): bool
    {
        return in_array($newStatus, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function shortlist(): static
    {
        return $this->transitionTo(self::STATUS_SHORTLISTED);
    }

    public function accept(): static
    {
        return $this->transitionTo(self::STATUS_ACCEPTED);
    }

    public function reject(): static
    {
        return $this->transitionTo(self::STATUS_REJECTED);
    }

    public function withdraw(): static
    {
        return $this->transitionTo(self::STATUS_WITHDRAWN);
    }

    private function transitionTo(string $status): static
    {
        if (!$this->canTransitionTo($status)) {
            throw new \DomainException(sprintf('Cannot change an application from "%s" to "%s".', $this->status, $status));
        }

        $this->status = $status;
        return $this;
    }

    public function canBeWithdrawn(): bool
    {
        return $this->canTransitionTo(self::STATUS_WITHDRAWN);
    }

    public function canReapply(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function reapply(?string $message, ?string $cvPath, ?string $coverLetterPath): static
    {
        if (!$this->canReapply()) {
            throw new \DomainException('Only a rejected application can be sent again.');
        }

        $this->status = self::STATUS_SUBMITTED;
        $this->message = $message;
        $this->cvPath = $cvPath;
        $this->coverLetterPath = $coverLetterPath;

        return $this;
    }
}
