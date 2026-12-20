<?php

namespace App\Entity;

use App\Repository\InternshipOfferRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: InternshipOfferRepository::class)]
#[ORM\Table(name: 'internship_offer')]
#[ORM\HasLifecycleCallbacks]
class InternshipOffer
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';

    public const TYPE_INITIATION = 'initiation';
    public const TYPE_PFE_TECH = 'pfe_tech';
    public const TYPE_PFE_ING = 'pfe_ing';
    public const TYPE_PFE_PERFECTIONNEMENT = 'pfe_perfectionnement';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    private ?string $title = null;

    // Optional: an offer has either a written description, a PDF catalog, or both.
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    // Relative path of the uploaded PDF catalog, e.g. uploads/offers/catalogs/abc.pdf
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $catalogPath = null;

    #[ORM\Column(type: 'date_immutable')]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $startDate = null;

    #[ORM\Column(type: 'date_immutable')]
    #[Assert\NotNull]
    #[Assert\GreaterThan(propertyPath: 'startDate')]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column]
    #[Assert\Positive]
    private ?int $durationWeeks = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private ?string $city = null;

    #[ORM\Column(length: 30)]
    #[Assert\Choice(choices: [self::TYPE_INITIATION, self::TYPE_PFE_TECH, self::TYPE_PFE_ING, self::TYPE_PFE_PERFECTIONNEMENT])]
    private string $type = self::TYPE_INITIATION;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $nbStudents = 1;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::STATUS_DRAFT, self::STATUS_PUBLISHED, self::STATUS_CLOSED])]
    private string $status = self::STATUS_DRAFT;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'offers')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Company $company = null;

    #[ORM\ManyToMany(targetEntity: Skill::class, inversedBy: 'offers')]
    #[ORM\JoinTable(name: 'internship_offer_skill')]
    private Collection $skills;

    public function __construct()
    {
        $this->skills = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getCatalogPath(): ?string { return $this->catalogPath; }
    public function setCatalogPath(?string $catalogPath): static { $this->catalogPath = $catalogPath; return $this; }

    public function getStartDate(): ?\DateTimeImmutable { return $this->startDate; }
    public function setStartDate(\DateTimeImmutable $startDate): static { $this->startDate = $startDate; return $this; }

    public function getEndDate(): ?\DateTimeImmutable { return $this->endDate; }
    public function setEndDate(\DateTimeImmutable $endDate): static { $this->endDate = $endDate; return $this; }

    public function getDurationWeeks(): ?int { return $this->durationWeeks; }
    public function setDurationWeeks(int $durationWeeks): static { $this->durationWeeks = $durationWeeks; return $this; }

    public function getCity(): ?string { return $this->city; }
    public function setCity(string $city): static { $this->city = $city; return $this; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }

    public function getNbStudents(): int { return $this->nbStudents; }
    public function setNbStudents(int $nbStudents): static { $this->nbStudents = $nbStudents; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function getCompany(): ?Company { return $this->company; }
    public function setCompany(?Company $company): static { $this->company = $company; return $this; }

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

    /** Only verified companies can publish offers. */
    public function canBePublished(): bool
    {
        return $this->company !== null && $this->company->isVerified();
    }

    public function publish(): static
    {
        if (!$this->canBePublished()) {
            throw new \LogicException('The company must be verified before publishing an offer.');
        }
        $this->status = self::STATUS_PUBLISHED;
        return $this;
    }

    public function close(): static
    {
        $this->status = self::STATUS_CLOSED;
        return $this;
    }
}
