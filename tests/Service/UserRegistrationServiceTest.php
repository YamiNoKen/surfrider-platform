<?php

namespace App\Tests\Service;

use App\Entity\User;
use App\Service\ActivityLogService;
use App\Service\UserRegistrationService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserRegistrationServiceTest extends TestCase
{
    public function testRegistrationRejectsNonInstitutionalEmail(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('getRepository');

        $service = new UserRegistrationService(
            $entityManager,
            $this->createMock(UserPasswordHasherInterface::class),
            $this->createMock(ActivityLogService::class)
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('@tek-up.tn');

        $service->registerStudent('student@example.com', 'Test', 'Student', 'a-secure-password');
    }

    public function testRegistrationRequiresAtLeastTwelvePasswordCharacters(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('getRepository');

        $service = new UserRegistrationService(
            $entityManager,
            $this->createMock(UserPasswordHasherInterface::class),
            $this->createMock(ActivityLogService::class)
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('12 characters');

        $service->registerStudent('student@tek-up.tn', 'Test', 'Student', 'short');
    }

    public function testRegistrationCreatesOnlyAStudentRoleAndHashesPassword(): void
    {
        $repository = $this->createMock(ObjectRepository::class);
        $repository->method('findOneBy')->willReturn(null);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->with(User::class)->willReturn($repository);
        $entityManager->expects(self::once())->method('persist')->with(self::callback(
            static fn (User $user): bool => $user->hasRole(User::ROLE_STUDENT)
                && !$user->hasRole(User::ROLE_ADMIN)
                && $user->getPassword() === 'hashed-password'
        ));

        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $hasher->expects(self::once())->method('hashPassword')->willReturn('hashed-password');

        $activityLog = $this->createMock(ActivityLogService::class);
        $activityLog->expects(self::once())->method('record');

        $service = new UserRegistrationService($entityManager, $hasher, $activityLog);
        $user = $service->registerStudent('STUDENT@TEK-UP.TN', 'Test', 'Student', 'a-secure-password');

        self::assertSame('student@tek-up.tn', $user->getEmail());
        self::assertSame('hashed-password', $user->getPassword());
        self::assertTrue($user->hasRole(User::ROLE_STUDENT));
        self::assertFalse($user->hasRole(User::ROLE_ADMIN));
    }
}
