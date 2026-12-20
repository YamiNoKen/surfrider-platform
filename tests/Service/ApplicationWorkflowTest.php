<?php

namespace App\Tests\Service;

use App\Entity\Application;
use App\Entity\Company;
use App\Entity\InternshipOffer;
use App\Entity\StudentProfile;
use App\Service\ApplicationWorkflow;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ApplicationWorkflowTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private ApplicationWorkflow $workflow;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->workflow = new ApplicationWorkflow(
            $this->em,
            $this->em->getRepository(Application::class),
            new NotificationService($this->em),
        );
        $this->em->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testStudentCannotApplyTwiceToTheSameOffer(): void
    {
        [$student, $offer] = $this->createData();

        $this->workflow->apply($student, $offer, 'Hello', 'applications/cv/x.pdf');

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('already applied');
        $this->workflow->apply($student, $offer);
    }

    public function testCannotApplyToANonPublishedOffer(): void
    {
        [$student, $offer] = $this->createData(InternshipOffer::STATUS_CLOSED);

        $this->expectException(\DomainException::class);
        $this->workflow->apply($student, $offer);
    }

    public function testWithdrawCreatesANotificationAndBlocksFurtherTransitions(): void
    {
        [$student, $offer] = $this->createData();
        $application = $this->workflow->apply($student, $offer);

        $this->workflow->withdraw($application);
        $this->assertSame(Application::STATUS_WITHDRAWN, $application->getStatus());

        $count = $this->em->getRepository(\App\Entity\Notification::class)->count(['recipient' => $student]);
        $this->assertSame(2, $count); // "sent" + "withdrawn"

        $this->expectException(\DomainException::class);
        $this->workflow->transition($application, Application::STATUS_ACCEPTED);
    }

    /** @return array{0: StudentProfile, 1: InternshipOffer} */
    private function createData(string $offerStatus = InternshipOffer::STATUS_PUBLISHED): array
    {
        $company = (new Company())->setName('Test Co')->setCity('Tunis')->setVerified(true);
        $start = new \DateTimeImmutable('+1 month');
        $offer = (new InternshipOffer())
            ->setTitle('Test offer')
            ->setCompany($company)
            ->setCity('Tunis')
            ->setStartDate($start)
            ->setEndDate($start->modify('+8 weeks'))
            ->setDurationWeeks(8)
            ->setStatus($offerStatus);
        $student = (new StudentProfile())
            ->setFirstName('Test')->setLastName('Student')
            ->setEmail('test.' . bin2hex(random_bytes(4)) . '@example.com');

        $this->em->persist($company);
        $this->em->persist($offer);
        $this->em->persist($student);
        $this->em->flush();

        return [$student, $offer];
    }
}