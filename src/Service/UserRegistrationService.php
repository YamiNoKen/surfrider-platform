<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserRegistrationService
{
    public const STUDENT_EMAIL_DOMAIN = 'tek-up.tn';
    public const MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ActivityLogService $activityLog
    ) {}

    /** Register a student account. The caller is responsible for flushing the unit of work. */
    public function registerStudent(string $email, string $firstName, string $lastName, string $plainPassword): User
    {
        $email = strtolower(trim($email));
        $firstName = trim($firstName);
        $lastName = trim($lastName);

        if ($email === '' || $firstName === '' || $lastName === '' || $plainPassword === '') {
            throw new \\InvalidArgumentException('Email, first name, last name, and password are required.');
        }
        if (strlen($email) > 180 || strlen($firstName) > 100 || strlen($lastName) > 100) {
            throw new \\InvalidArgumentException('Email and name fields exceed their maximum allowed length.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \\InvalidArgumentException('A valid email address is required.');
        }

        $emailDomain = substr($email, strrpos($email, '@') + 1);
        if ($emailDomain !== self::STUDENT_EMAIL_DOMAIN) {
            throw new \\InvalidArgumentException(sprintf(
                'Registration requires a TEK-UP student email ending in @%s.',
                self::STUDENT_EMAIL_DOMAIN
            ));
        }

        if (strlen($plainPassword) < self::MIN_PASSWORD_LENGTH) {
            throw new \\InvalidArgumentException(sprintf(
                'The password must contain at least %d characters.',
                self::MIN_PASSWORD_LENGTH
            ));
        }
        if ($this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]) !== null) {
            throw new \\DomainException('An account already exists with this email address.');
        }

        $user = (new User())
            ->setEmail($email)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setRoles([User::ROLE_STUDENT]);

        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        $this->entityManager->persist($user);
        $this->activityLog->record($user, 'user.registered', 'User');

        return $user;
    }
}
