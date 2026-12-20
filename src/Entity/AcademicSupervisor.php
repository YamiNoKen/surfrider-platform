<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity]
#[ORM\Table(name: 'academic_supervisor')]
class AcademicSupervisor extends User
{
    #[ORM\OneToMany(mappedBy: 'supervisor', targetEntity: InternshipAgreement::class)]
    private Collection $agreements;

    public function __construct() { parent::__construct(); $this->agreements = new ArrayCollection(); }
    /** @return Collection<int, InternshipAgreement> */
    public function getAgreements(): Collection { return $this->agreements; }

    public function getRoles(): array
    {
        return array_values(array_unique([...parent::getRoles(), self::ROLE_SUPERVISOR]));
    }
}
