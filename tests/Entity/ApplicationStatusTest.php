<?php

namespace App\Tests\Entity;

use App\Entity\Application;
use PHPUnit\Framework\TestCase;

class ApplicationStatusTest extends TestCase
{
    public function testNewApplicationStartsAsSubmitted(): void
    {
        self::assertSame(Application::STATUS_SUBMITTED, (new Application())->getStatus());
        self::assertSame('submitted', Application::STATUS_SUBMITTED);
    }

    public function testSubmittedApplicationCanBeShortlisted(): void
    {
        $application = new Application();

        self::assertTrue($application->canTransitionTo(Application::STATUS_SHORTLISTED));
        $application->setStatus(Application::STATUS_SHORTLISTED);

        self::assertSame('shortlisted', $application->getStatus());
        self::assertTrue($application->canTransitionTo(Application::STATUS_ACCEPTED));
    }

    public function testShortlistedApplicationCanBeRejectedOrWithdrawn(): void
    {
        $application = (new Application())->setStatus(Application::STATUS_SHORTLISTED);

        self::assertTrue($application->canTransitionTo(Application::STATUS_REJECTED));
        self::assertTrue($application->canTransitionTo(Application::STATUS_WITHDRAWN));
    }

    public function testRejectedApplicationCannotBeTransitionedAgain(): void
    {
        $application = (new Application())->setStatus(Application::STATUS_REJECTED);

        self::assertFalse($application->canTransitionTo(Application::STATUS_ACCEPTED));
        self::assertFalse($application->canTransitionTo(Application::STATUS_SHORTLISTED));
    }

    public function testUnknownStatusIsRejected(): void
    {
        $this->expectException(\\InvalidArgumentException::class);

        (new Application())->setStatus('pending');
    }
}
