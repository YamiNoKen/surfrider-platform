<?php

namespace App\Entity;

use App\Repository\CompanyRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CompanyRepository::class)]
#[ORM\Table(name: 'company')]
class Company
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    private ?string $name = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $sector = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private ?string $city = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url]
    private ?string $website = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logoPath = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $verified = false;

    #[ORM\OneToMany(mappedBy: 'company', targetEntity: CompanyRepresentative::class)]
    private Collection $representatives;

    #[ORM\OneToMany(mappedBy: 'company', targetEntity: InternshipOffer::class, orphanRemoval: true)]
    private Collection $offers;

    public function __construct() { $this->offers = new ArrayCollection(); $this->representatives = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }
    public function getSector(): ?string { return $this->sector; }
    public function setSector(?string $sector): static { $this->sector = $sector; return $this; }
    public function getCity(): ?string { return $this->city; }
    public function setCity(string $city): static { $this->city = $city; return $this; }
    public function getWebsite(): ?string { return $this->website; }
    public function setWebsite(?string $website): static { $this->website = $website; return $this; }
    public function getLogoPath(): ?string { return $this->logoPath; }
    public function setLogoPath(?string $logoPath): static { $this->logoPath = $logoPath; return $this; }
    public function isVerified(): bool { return $this->verified; }
    public function setVerified(bool $verified): static { $this->verified = $verified; return $this; }
    /** @return Collection<int, CompanyRepresentative> */
    public function getRepresentatives(): Collection { return $this->representatives; }
    public function addRepresentative(CompanyRepresentative $representative): static
    {
        if (!$this->representatives->contains($representative)) {
            $this->representatives->add($representative);
            $representative->setCompany($this);
        }
        return $this;
    }
    public function removeRepresentative(CompanyRepresentative $representative): static
    {
        if ($this->representatives->removeElement($representative) && $representative->getCompany() === $this) {
            $representative->setCompany(null);
        }
        return $this;
    }
    /** @return Collection<int, InternshipOffer> */
    public function getOffers(): Collection { return $this->offers; }
    public function addOffer(InternshipOffer $offer): static
    {
        if (!$this->offers->contains($offer)) {
            $this->offers->add($offer);
            $offer->setCompany($this);
        }
        return $this;
    }
    public function removeOffer(InternshipOffer $offer): static
    {
        if ($this->offers->removeElement($offer) && $offer->getCompany() === $this) {
            $offer->setCompany(null);
        }
        return $this;
    }
    public function __toString(): string { return (string) $this->name; }
}
