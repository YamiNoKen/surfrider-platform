<?php

namespace App\Tests\Entity;

use App\Entity\Application;
use PHPUnit\Framework\TestCase;

class ApplicationStatusTest extends TestCase
{
    public function testStatusesMatchTheProjectSpecification(): void
    {
        self::assertSame(
            ['submitted', 'shortlisted', 'accepted', 'rejected', 'withdrawn'],
            Application::STATUSES
        );
    }

    public function testSubmittedApplicationCanBeShortlisted(): void
    {
        $application = new Application();

        self::assertSame(Application::STATUS_SUBMITTED, $application->getStatus());
        self::assertTrue($application->canTransitionTo(Application::STATUS_SHORTLISTED));
    }

    public function testShortlistedApplicationCanBeAcceptedOrRejected(): void
    {
        $application = (new Application())->setStatus(Application::STATUS_SHORTLISTED);

        self::assertTrue($application->canTransitionTo(Application::STATUS_ACCEPTED));
        self::assertTrue($application->canTransitionTo(Application::STATUS_REJECTED));
    }

    public function testRejectedApplicationCanBeSubmittedAgain(): void
    {
        $application = (new Application())->setStatus(Application::STATUS_REJECTED);
        $application->reapply('Updated application', 'cv.pdf', 'letter.pdf');

        self::assertSame(Application::STATUS_SUBMITTED, $application->getStatus());
        self::assertFalse($application->canReapply());
    }

    public function testDomainMethodsMoveApplicationThroughItsWorkflow(): void
    {
        $application = new Application();

        $application->shortlist()->accept();

        self::assertSame(Application::STATUS_ACCEPTED, $application->getStatus());
        self::assertFalse($application->canBeWithdrawn());
    }

    public function testAcceptedApplicationCannotBeWithdrawn(): void
    {
        $application = (new Application())->setStatus(Application::STATUS_ACCEPTED);

        self::assertFalse($application->canBeWithdrawn());
    }

    public function testWithdrawnApplicationCannotBeAccepted(): void
    {
        $application = (new Application())->setStatus(Application::STATUS_WITHDRAWN);

        self::assertFalse($application->canTransitionTo(Application::STATUS_ACCEPTED));
    }
}
