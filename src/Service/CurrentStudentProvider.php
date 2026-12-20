<?php

namespace App\Service;

use App\Entity\StudentProfile;
use App\Repository\StudentProfileRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * TEMPORARY replacement for the logged-in user (Member 3 has not delivered User yet).
 * Later: return $security->getUser()?->getStudentProfile() instead.
 */
class CurrentStudentProvider
{
    private const SESSION_KEY = 'student_profile_id';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly StudentProfileRepository $profiles,
    ) {
    }

    public function get(): ?StudentProfile
    {
        $id = $this->requestStack->getSession()->get(self::SESSION_KEY);

        return $id ? $this->profiles->find($id) : null;
    }

    public function set(StudentProfile $profile): void
    {
        $this->requestStack->getSession()->set(self::SESSION_KEY, $profile->getId());
    }
}