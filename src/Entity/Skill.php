<?php

namespace App\Entity;

use App\Repository\SkillRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SkillRepository::class)]
#[ORM\Table(name: 'skill')]
#[ORM\UniqueConstraint(name: 'UNIQ_SKILL_NAME', columns: ['name'])]
class Skill
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    private ?string $name = null;

    #[ORM\ManyToMany(targetEntity: InternshipOffer::class, mappedBy: 'skills')]
    private Collection $offers;

    #[ORM\ManyToMany(targetEntity: StudentProfile::class, mappedBy: 'skills')]
    private Collection $studentProfiles;

    public function __construct()
    {
        $this->offers = new ArrayCollection();
        $this->studentProfiles = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    /** @return Collection<int, InternshipOffer> */
    public function getOffers(): Collection { return $this->offers; }

    /** @return Collection<int, StudentProfile> */
    public function getStudentProfiles(): Collection { return $this->studentProfiles; }

    public function addStudentProfile(StudentProfile $profile): static
    {
        if (!$this->studentProfiles->contains($profile)) {
            $this->studentProfiles->add($profile);
            $profile->addSkill($this);
        }
        return $this;
    }

    public function removeStudentProfile(StudentProfile $profile): static
    {
        if ($this->studentProfiles->removeElement($profile)) {
            $profile->removeSkill($this);
        }
        return $this;
    }

    public function __toString(): string { return (string) $this->name; }
}
