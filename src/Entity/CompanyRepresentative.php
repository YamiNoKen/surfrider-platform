<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'company_representative')]
class CompanyRepresentative extends User
{
    #[ORM\ManyToOne(inversedBy: 'representatives', targetEntity: Company::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Company $company = null;

    public function getCompany(): ?Company { return $this->company; }
    public function setCompany(?Company $company): static
    {
        $this->company = $company;
        if ($company !== null && !$company->getRepresentatives()->contains($this)) { $company->addRepresentative($this); }
        return $this;
    }
    public function getRoles(): array
    {
        return array_values(array_unique([...parent::getRoles(), self::ROLE_COMPANY]));
    }
}
