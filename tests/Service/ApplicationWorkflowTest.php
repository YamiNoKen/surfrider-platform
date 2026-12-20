<?php

namespace App\Tests\Service;

use App\Entity\Application;
use App\Entity\Company;
use App\Entity\CompanyRepresentative;
use App\Entity\InternshipOffer;
use App\Entity\Notification;
use App\Entity\StudentProfile;
use App\Entity\User;
use App\Service\ApplicationWorkflow;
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
        $this->workflow = static::getContainer()->get(ApplicationWorkflow::class);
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
        $this->workflow->apply($student, $offer, 'Hello', 'applications/cv/x.pdf', 'applications/letters/x.pdf');

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('already applied');
        $this->workflow->apply($student, $offer, 'Hello', 'applications/cv/y.pdf', 'applications/letters/y.pdf');
    }

    public function testCannotApplyToANonPublishedOffer(): void
    {
        [$student, $offer] = $this->createData(InternshipOffer::STATUS_CLOSED);

        $this->expectException(\DomainException::class);
        $this->workflow->apply($student, $offer, 'Hello', 'applications/cv/x.pdf', 'applications/letters/x.pdf');
    }

    public function testSubmittedApplicationCanBeShortlistedAndAccepted(): void
    {
        [$student, $offer] = $this->createData();
        $application = $this->workflow->apply($student, $offer, 'Hello', 'applications/cv/x.pdf', 'applications/letters/x.pdf');

        self::assertSame(Application::STATUS_SUBMITTED, $application->getStatus());

        $this->workflow->transition($application, Application::STATUS_SHORTLISTED);
        self::assertSame(Application::STATUS_SHORTLISTED, $application->getStatus());

        $this->workflow->transition($application, Application::STATUS_ACCEPTED);
        self::assertSame(Application::STATUS_ACCEPTED, $application->getStatus());

        self::assertSame(3, $this->em->getRepository(Notification::class)->count(['recipient' => $student->getUser()]));
    }

    public function testCompanyRepresentativeReceivesApplicationNotification(): void
    {
        [$student, $offer, $representative] = $this->createData();

        $this->workflow->apply($student, $offer, 'Hello', 'applications/cv/x.pdf', 'applications/letters/x.pdf');

        self::assertSame(1, $this->em->getRepository(Notification::class)->count(['recipient' => $representative]));
    }

    public function testIncompleteStudentProfileCannotApply(): void
    {
        [$student, $offer] = $this->createData();
        $student->setPromotion(null);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Complete your student number');
        $this->workflow->apply($student, $offer, 'Hello', 'applications/cv/x.pdf', 'applications/letters/x.pdf');
    }

    public function testWithdrawCreatesNotificationAndBlocksFurtherTransitions(): void
    {
        [$student, $offer] = $this->createData();
        $application = $this->workflow->apply($student, $offer, 'Hello', 'applications/cv/x.pdf', 'applications/letters/x.pdf');

        $this->workflow->withdraw($application);

        self::assertSame(Application::STATUS_WITHDRAWN, $application->getStatus());
        self::assertSame(2, $this->em->getRepository(Notification::class)->count(['recipient' => $student->getUser()]));

        $this->expectException(\DomainException::class);
        $this->workflow->transition($application, Application::STATUS_ACCEPTED);
    }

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

        $representative = (new CompanyRepresentative())
            ->setEmail('company.'.bin2hex(random_bytes(4)).'@example.com')
            ->setFirstName('Company')
            ->setLastName('Representative')
            ->setPassword('test-hash')
            ->setCompany($company);

        $user = (new User())
            ->setEmail('test.'.bin2hex(random_bytes(4)).'@example.com')
            ->setFirstName('Test')
            ->setLastName('Student')
            ->setRoles([User::ROLE_STUDENT])
            ->setPassword('test-hash');

        $student = (new StudentProfile())
            ->setStudentNumber('TEST-'.bin2hex(random_bytes(4)))
            ->setProgram('Computer Science')
            ->setPromotion('2026')
            ->setUser($user);

        $this->em->persist($company);
        $this->em->persist($offer);
        $this->em->persist($representative);
        $this->em->persist($user);
        $this->em->persist($student);
        $this->em->flush();

        return [$student, $offer, $representative];
    }
}
