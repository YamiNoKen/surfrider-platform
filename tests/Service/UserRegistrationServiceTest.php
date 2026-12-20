<?php

namespace App\Tests\Service;

use App\Entity\User;
use App\Service\ActivityLogService;
use App\Service\UserRegistrationService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserRegistrationServiceTest extends TestCase
{
    public function testRegistersAStudentWithAnInstitutionalEmailAndHashedPassword(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('findOneBy')->willReturn(null);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->with(User::class)->willReturn($repository);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(User::class));

        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $hasher->expects(self::once())
            ->method('hashPassword')
            ->with(self::isInstanceOf(User::class), 'a-strong-password')
            ->willReturn('hashed-password');

        $activityLog = $this->createMock(ActivityLogService::class);
        $activityLog->expects(self::once())->method('record');

        $service = new UserRegistrationService($entityManager, $hasher, $activityLog);
        $user = $service->registerStudent('  STUDENT@TEK-UP.TN ', ' Test ', ' Student ', 'a-strong-password');

        self::assertSame('student@tek-up.tn', $user->getEmail());
        self::assertSame('Test', $user->getFirstName());
        self::assertSame('Student', $user->getLastName());
        self::assertSame([User::ROLE_STUDENT, 'ROLE_USER'], $user->getRoles());
        self::assertSame('hashed-password', $user->getPassword());
    }

    public function testRejectsNonInstitutionalEmailAddresses(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $activityLog = $this->createMock(ActivityLogService::class);

        $service = new UserRegistrationService($entityManager, $hasher, $activityLog);

        $this->expectException(\\InvalidArgumentException::class);
        $this->expectExceptionMessage('TEK-UP student email');

        $service->registerStudent('student@gmail.com', 'Test', 'Student', 'a-strong-password');
    }

    public function testRejectsPasswordsShorterThanTwelveCharacters(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $activityLog = $this->createMock(ActivityLogService::class);

        $service = new UserRegistrationService($entityManager, $hasher, $activityLog);

        $this->expectException(\\InvalidArgumentException::class);
        $this->expectExceptionMessage('at least 12 characters');

        $service->registerStudent('student@tek-up.tn', 'Test', 'Student', 'short-pass');
    }
}
