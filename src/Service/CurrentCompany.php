<?php
namespace App\Service;
use App\Entity\Company;
use App\Entity\CompanyRepresentative;
use Symfony\Bundle\SecurityBundle\Security;
class CurrentCompany {
 public function __construct(private readonly Security $security) {}
 public function get(): ?Company {
  $user=$this->security->getUser();
  return $user instanceof CompanyRepresentative ? $user->getCompany() : null;
 }
}
