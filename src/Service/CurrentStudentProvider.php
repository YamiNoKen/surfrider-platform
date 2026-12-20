<?php
namespace App\Service;
use App\Entity\StudentProfile;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
class CurrentStudentProvider {
 public function __construct(private readonly Security $security) {}
 public function get(): ?StudentProfile {
  $user=$this->security->getUser();
  return $user instanceof User && $user->hasRole(User::ROLE_STUDENT) ? $user->getStudentProfile() : null;
 }
}
