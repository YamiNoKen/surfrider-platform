<?php

namespace App\Tests\Entity;

use App\Entity\StudentProfile;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function testStudentRoleIsReturnedWithBaseRole(): void
    {
        $user = (new User())->setRoles([User::ROLE_STUDENT]);

        self::assertContains(User::ROLE_STUDENT, $user->getRoles());
        self::assertContains('ROLE_USER', $user->getRoles());
    }

    public function testOnlyStudentAccountsCanOwnStudentProfiles(): void
    {
        $this->expectException(\DomainException::class);

        (new StudentProfile())->setUser(new User());
    }

    public function testStudentAccountCanOwnStudentProfile(): void
    {
        $user = (new User())->setRoles([User::ROLE_STUDENT]);
        $profile = (new StudentProfile())->setUser($user);

        self::assertSame($user, $profile->getUser());
        self::assertSame($profile, $user->getStudentProfile());
    }
}
