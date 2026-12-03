<?php

namespace App\Tests\Form;

use App\Entity\AcademicPeriod;
use App\Form\AcademicPeriodType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Forms;

class AcademicPeriodTypeTest extends TestCase
{
    public function testSubmittedDatesRemainImmutable(): void
    {
        $period = new AcademicPeriod();
        $form = Forms::createFormFactoryBuilder()
            ->getFormFactory()
            ->create(AcademicPeriodType::class, $period);

        $form->submit([
            'name' => '2026-2027',
            'startsAt' => '2026-09-01',
            'endsAt' => '2027-08-31',
            'isCurrent' => '1',
        ]);

        self::assertTrue($form->isSynchronized());
        self::assertInstanceOf(\DateTimeImmutable::class, $period->getStartsAt());
        self::assertInstanceOf(\DateTimeImmutable::class, $period->getEndsAt());
        self::assertTrue($period->isCurrent());
    }
}
