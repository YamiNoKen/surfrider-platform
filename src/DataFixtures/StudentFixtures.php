<?php

namespace App\DataFixtures;

use App\Entity\Application;
use App\Entity\InternshipOffer;
use App\Entity\Notification;
use App\Entity\StudentProfile;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class StudentFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [CatalogFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $studentData = [
            ['Amine', 'Ben Salah', 'amine.bensalah@example.com', 'Tunis', 'Year 3'],
            ['Sara', 'Trabelsi', 'sara.trabelsi@example.com', 'Sfax', 'Year 4'],
            ['Youssef', 'Gharbi', 'youssef.gharbi@example.com', 'Gabès', 'Year 5'],
        ];

        $students = [];
        foreach ($studentData as [$first, $last, $email, $city, $level]) {
            $student = (new StudentProfile())
                ->setFirstName($first)->setLastName($last)->setEmail($email)
                ->setCity($city)->setStudyLevel($level)
                ->setUniversity('TEK-UP')->setFieldOfStudy('Computer science')
                ->setPhone('+216 20 000 000')
                ->setBio('Motivated student looking for an internship.');
            $manager->persist($student);
            $students[] = $student;
        }

        // [student, offer, status]
        $applications = [
            [0, 0, Application::STATUS_PENDING],
            [0, 1, Application::STATUS_ACCEPTED],
            [0, 2, Application::STATUS_REJECTED],
            [1, 0, Application::STATUS_PENDING],
            [1, 3, Application::STATUS_WITHDRAWN],
            [2, 1, Application::STATUS_PENDING],
        ];
        foreach ($applications as [$studentIndex, $offerIndex, $status]) {
            /** @var InternshipOffer $offer */
            $offer = $this->getReference('offer_' . $offerIndex, InternshipOffer::class);

            $application = (new Application())
                ->setStudentProfile($students[$studentIndex])
                ->setInternshipOffer($offer)
                ->setStatus($status)
                ->setMessage('I am very interested in this internship.');
            $manager->persist($application);

            $notification = (new Notification())
                ->setRecipient($students[$studentIndex])
                ->setMessage(sprintf('Your application to "%s" is now %s.', $offer->getTitle(), $status))
                ->setIsRead($status === Application::STATUS_PENDING);
            $manager->persist($notification);
        }

        $manager->flush();
    }
}