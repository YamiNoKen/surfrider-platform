<?php

namespace App\Entity;

use App\Repository\StudentProfileRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: StudentProfileRepository::class)]
#[ORM\Table(name: 'student_profile')]
#[ORM\UniqueConstraint(name: 'UNIQ_STUDENT_NUMBER', columns: ['student_number'])]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['studentNumber'], message: 'A student profile already exists with this student number.')]
class StudentProfile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 30)]
    private ?string $studentNumber = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    private ?string $program = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    private ?string $promotion = null;

    // Relative path to the student's uploaded CV.
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $cvPath = null;

    // Public relative path to the student's profile photo.
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoPath = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(mappedBy: 'studentProfile', targetEntity: Application::class)]
    private Collection $applications;

    #[ORM\ManyToMany(targetEntity: Skill::class)]
    #[ORM\JoinTable(name: 'student_profile_skill')]
    private Collection $skills;

    #[ORM\OneToOne(inversedBy: 'studentProfile', targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    public function __construct()
    {
        $this->applications = new ArrayCollection();
        $this->skills = new ArrayCollection();
    }

    public function getUser(): ?User { return $this->user; }

    public function setUser(?User $user): static
    {
        if ($user !== null && !$user->hasRole(User::ROLE_STUDENT)) {
            throw new \DomainException('Only a student account can own a student profile.');
        }

        $this->user = $user;
        if ($user !== null && $user->getStudentProfile() !== $this) {
            $user->setStudentProfile($this);
        }
        return $this;
    }

    #[ORM\PrePersist]
    public function onCreate(): void
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function onUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getStudentNumber(): ?string { return $this->studentNumber; }
    public function setStudentNumber(string $studentNumber): static
    {
        $this->studentNumber = trim($studentNumber);
        return $this;
    }

    public function getProgram(): ?string { return $this->program; }
    public function setProgram(string $program): static
    {
        $this->program = trim($program);
        return $this;
    }

    public function getPromotion(): ?string { return $this->promotion; }
    public function setPromotion(string $promotion): static
    {
        $this->promotion = trim($promotion);
        return $this;
    }

    public function getCvPath(): ?string { return $this->cvPath; }
    public function setCvPath(?string $cvPath): static { $this->cvPath = $cvPath; return $this; }

    public function getPhotoPath(): ?string { return $this->photoPath; }
    public function setPhotoPath(?string $photoPath): static { $this->photoPath = $photoPath; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    /** @return Collection<int, Application> */
    public function getApplications(): Collection { return $this->applications; }

    /** @return Collection<int, Skill> */
    public function getSkills(): Collection { return $this->skills; }

    public function addSkill(Skill $skill): static
    {
        if (!$this->skills->contains($skill)) {
            $this->skills->add($skill);
        }
        return $this;
    }

    public function removeSkill(Skill $skill): static
    {
        $this->skills->removeElement($skill);
        return $this;
    }

    public function __toString(): string
    {
        return $this->studentNumber ?? 'Student profile';
    }
}
