<?php

namespace App\Entity;

use App\Repository\StudentProfileRepository;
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
    public const LEVELS = ['Year 1', 'Year 2', 'Year 3', 'Year 4', 'Year 5'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Length(max: 30)]
    private ?string $studentNumber = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150)]
    private ?string $program = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $promotion = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Regex(pattern: '/^[0-9+\s().-]{8,30}$/', message: 'Invalid phone number.')]
    private ?string $phone = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $address = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $city = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150)]
    private ?string $university = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150)]
    private ?string $fieldOfStudy = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Choice(choices: self::LEVELS)]
    private ?string $studyLevel = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $bio = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoPath = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $cvPath = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(message: 'Enter a valid LinkedIn URL.')]
    private ?string $linkedin = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(message: 'Enter a valid GitHub URL.')]
    private ?string $github = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(mappedBy: 'studentProfile', targetEntity: Application::class)]
    private \Doctrine\Common\Collections\Collection $applications;

    #[ORM\ManyToMany(targetEntity: Skill::class, inversedBy: 'studentProfiles')]
    #[ORM\JoinTable(name: 'student_profile_skill')]
    private \Doctrine\Common\Collections\Collection $skills;

    #[ORM\OneToOne(inversedBy: 'studentProfile', targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
    private ?User $user = null;

    public function __construct()
    {
        $this->applications = new \Doctrine\Common\Collections\ArrayCollection();
        $this->skills = new \Doctrine\Common\Collections\ArrayCollection();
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
    public function onUpdate(): void { $this->updatedAt = new \DateTimeImmutable(); }

    public function getId(): ?int { return $this->id; }

    public function getStudentNumber(): ?string { return $this->studentNumber; }
    public function setStudentNumber(?string $studentNumber): static { $this->studentNumber = $studentNumber !== null ? trim($studentNumber) : null; return $this; }

    public function getProgram(): ?string { return $this->program; }
    public function setProgram(?string $program): static { $this->program = $program !== null ? trim($program) : null; return $this; }

    public function getPromotion(): ?string { return $this->promotion; }
    public function setPromotion(?string $promotion): static { $this->promotion = $promotion !== null ? trim($promotion) : null; return $this; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): static { $this->phone = $phone; return $this; }

    public function getAddress(): ?string { return $this->address; }
    public function setAddress(?string $address): static { $this->address = $address; return $this; }

    public function getCity(): ?string { return $this->city; }
    public function setCity(?string $city): static { $this->city = $city; return $this; }

    public function getUniversity(): ?string { return $this->university; }
    public function setUniversity(?string $university): static { $this->university = $university; return $this; }

    public function getFieldOfStudy(): ?string { return $this->fieldOfStudy; }
    public function setFieldOfStudy(?string $fieldOfStudy): static { $this->fieldOfStudy = $fieldOfStudy; return $this; }

    public function getStudyLevel(): ?string { return $this->studyLevel; }
    public function setStudyLevel(?string $studyLevel): static { $this->studyLevel = $studyLevel; return $this; }

    public function getBio(): ?string { return $this->bio; }
    public function setBio(?string $bio): static { $this->bio = $bio; return $this; }

    public function getPhotoPath(): ?string { return $this->photoPath; }
    public function setPhotoPath(?string $photoPath): static { $this->photoPath = $photoPath; return $this; }

    public function getCvPath(): ?string { return $this->cvPath; }
    public function setCvPath(?string $cvPath): static { $this->cvPath = $cvPath; return $this; }

    public function getLinkedin(): ?string { return $this->linkedin; }
    public function setLinkedin(?string $linkedin): static { $this->linkedin = $linkedin !== null && trim($linkedin) !== '' ? trim($linkedin) : null; return $this; }

    public function getGithub(): ?string { return $this->github; }
    public function setGithub(?string $github): static { $this->github = $github !== null && trim($github) !== '' ? trim($github) : null; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getFullName(): string { return $this->user?->getFullName() ?? 'Student profile'; }

    /** @return \Doctrine\Common\Collections\Collection<int, Application> */
    public function getApplications(): \Doctrine\Common\Collections\Collection { return $this->applications; }

    /** @return \Doctrine\Common\Collections\Collection<int, Skill> */
    public function getSkills(): \Doctrine\Common\Collections\Collection { return $this->skills; }

    public function addSkill(Skill $skill): static
    {
        if (!$this->skills->contains($skill)) { $this->skills->add($skill); }
        return $this;
    }

    public function removeSkill(Skill $skill): static { $this->skills->removeElement($skill); return $this; }

    public function __toString(): string { return $this->getFullName(); }
}
