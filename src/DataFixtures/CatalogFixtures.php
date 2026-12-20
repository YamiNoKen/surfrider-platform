<?php

namespace App\DataFixtures;

use App\Entity\Company;
use App\Entity\InternshipOffer;
use App\Entity\Skill;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class CatalogFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $skills = [];
        foreach (['PHP', 'Symfony', 'JavaScript', 'Python', 'SQL', 'Docker'] as $name) {
            $skill = (new Skill())->setName($name);
            $manager->persist($skill);
            $skills[] = $skill;
        }

        $companies = [];
        $companyData = [
            ['Tunisie Telecom', 'Telecom', 'Tunis', 'https://www.tunisietelecom.tn'],
            ['Vermeg', 'Software', 'Tunis', 'https://www.vermeg.com'],
            ['Sfax Digital', 'IT services', 'Sfax', 'https://example.com'],
        ];
        foreach ($companyData as [$name, $sector, $city, $website]) {
            $company = (new Company())
                ->setName($name)->setSector($sector)->setCity($city)
                ->setWebsite($website)->setVerified(true);
            $manager->persist($company);
            $companies[] = $company;
        }

        $offerData = [
            ['Symfony backend intern', 0, 12, InternshipOffer::TYPE_PFE_ING, [0, 1, 4]],
            ['Frontend JavaScript intern', 1, 8, InternshipOffer::TYPE_INITIATION, [2]],
            ['Data analysis intern', 1, 16, InternshipOffer::TYPE_PFE_TECH, [3, 4]],
            ['DevOps intern', 2, 10, InternshipOffer::TYPE_PFE_PERFECTIONNEMENT, [5, 3]],
        ];
        foreach ($offerData as $i => [$title, $companyIndex, $weeks, $type, $skillIndexes]) {
            $start = new \DateTimeImmutable('+1 month');
            $offer = (new InternshipOffer())
                ->setTitle($title)
                ->setDescription('Sample offer: ' . $title)
                ->setCompany($companies[$companyIndex])
                ->setCity($companies[$companyIndex]->getCity())
                ->setStartDate($start)
                ->setEndDate($start->modify("+$weeks weeks"))
                ->setDurationWeeks($weeks)
                ->setType($type)
                ->setNbStudents(2)
                ->setStatus(InternshipOffer::STATUS_PUBLISHED);
            foreach ($skillIndexes as $skillIndex) {
                $offer->addSkill($skills[$skillIndex]);
            }
            $manager->persist($offer);
            $this->addReference('offer_' . $i, $offer);
        }

        $manager->flush();
    }
}