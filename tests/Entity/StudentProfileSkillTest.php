<?php

namespace App\Tests\Entity;

use App\Entity\Skill;
use App\Entity\StudentProfile;
use PHPUnit\Framework\TestCase;

class StudentProfileSkillTest extends TestCase
{
    public function testStudentCanAddAndRemoveSkills(): void
    {
        $skill = (new Skill())->setName('PHP');
        $profile = new StudentProfile();

        $profile->addSkill($skill);
        self::assertTrue($profile->getSkills()->contains($skill));

        $profile->removeSkill($skill);
        self::assertFalse($profile->getSkills()->contains($skill));
    }
}
