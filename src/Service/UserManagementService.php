<?php

namespace App\Service;

use App\Entity\AcademicSupervisor;
use App\Entity\Administrator;
use App\Entity\Company;
use App\Entity\CompanyRepresentative;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserManagementService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ActivityLogService $activityLog
    ) {}

    public function createAcademicSupervisor(
        Administrator $admin,
        string $email,
        string $firstName,
        string $lastName,
        string $plainPassword
    ): AcademicSupervisor {
        $supervisor = new AcademicSupervisor();
        $this->prepareAccount($admin, $supervisor, $email, $firstName, $lastName, $plainPassword);
        return $supervisor;
    }

    public function createCompanyRepresentative(
        Administrator $admin,
        ?Company $company,
        string $email,
        string $firstName,
        string $lastName,
        string $plainPassword
    ): CompanyRepresentative {
        $representative = new CompanyRepresentative();
        $representative->setCompany($company);
        $this->prepareAccount($admin, $representative, $email, $firstName, $lastName, $plainPassword);
        return $representative;
    }

    public function createAdministrator(
        Administrator $admin,
        string $email,
        string $firstName,
        string $lastName,
        string $plainPassword
    ): Administrator {
        $newAdmin = new Administrator();
        $this->prepareAccount($admin, $newAdmin, $email, $firstName, $lastName, $plainPassword);
        return $newAdmin;
    }

    public function resetPassword(Administrator $admin, User $account, string $plainPassword): void
    {
        if ($admin->getId() === null) {
            throw new \DomainException('An authenticated, persisted administrator is required.');
        }
        if (strlen($plainPassword) < 12) {
            throw new \InvalidArgumentException('The password must contain at least 12 characters.');
        }

        $account->setPassword($this->passwordHasher->hashPassword($account, $plainPassword));
        $this->activityLog->record($admin, 'user.password_reset', 'User', $account->getId(), [
            'account_email' => $account->getEmail(),
        ]);
    }

    private function prepareAccount(
        Administrator $admin,
        User $account,
        string $email,
        string $firstName,
        string $lastName,
        string $plainPassword
    ): void {
        if ($admin->getId() === null) {
            throw new \DomainException('An authenticated, persisted administrator is required to manage accounts.');
        }

        $email = strtolower(trim($email));
        $firstName = trim($firstName);
        $lastName = trim($lastName);

        if ($email === '' || $firstName === '' || $lastName === '' || strlen($plainPassword) < 12) {
            throw new \InvalidArgumentException('A valid email, first name, last name, and password of at least 12 characters are required.');
        }
        if (strlen($email) > 180 || strlen($firstName) > 100 || strlen($lastName) > 100) {
            throw new \InvalidArgumentException('Email and name fields exceed their maximum allowed length.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('A valid email address is required.');
        }
        if ($this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]) !== null) {
            throw new \DomainException('An account already exists with this email address.');
        }

        $account
            ->setEmail($email)
            ->setFirstName($firstName)
            ->setLastName($lastName);
        $account->setPassword($this->passwordHasher->hashPassword($account, $plainPassword));

        $this->entityManager->persist($account);
        $this->activityLog->record($admin, 'user.account_created', 'User', null, [
            'account_email' => $email,
            'account_type' => $account::class,
        ]);
    }
}
