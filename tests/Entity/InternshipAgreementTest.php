<?php

namespace App\Tests\Entity;

use App\Entity\InternshipAgreement;
use PHPUnit\Framework\TestCase;

class InternshipAgreementTest extends TestCase
{
    public function testPendingAgreementCanBeSigned(): void
    {
        $agreement = (new InternshipAgreement())->setStatus(InternshipAgreement::STATUS_PENDING);

        $agreement->sign();

        self::assertSame(InternshipAgreement::STATUS_SIGNED, $agreement->getStatus());
        self::assertInstanceOf(\DateTimeImmutable::class, $agreement->getSignedAt());
    }

    public function testDraftAgreementCannotBeSigned(): void
    {
        $this->expectException(\LogicException::class);

        (new InternshipAgreement())->sign();
    }

    public function testSignedStatusCannotBeAssignedDirectly(): void
    {
        $this->expectException(\LogicException::class);

        (new InternshipAgreement())->setStatus(InternshipAgreement::STATUS_SIGNED);
    }

    public function testAgreementCannotMoveBackToDraft(): void
    {
        $agreement = (new InternshipAgreement())->setStatus(InternshipAgreement::STATUS_PENDING);

        $this->expectException(\LogicException::class);
        $agreement->setStatus(InternshipAgreement::STATUS_DRAFT);
    }
}
