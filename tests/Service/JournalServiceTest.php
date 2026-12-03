<?php

namespace App\Tests\Service;

use App\Entity\JournalEntry;
use App\Entity\PfeSubject;
use App\Entity\StaffUser;
use App\Service\JournalService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class JournalServiceTest extends TestCase
{
    public function testLifecycleEntryKeepsSubjectActorAndBoundedDetails(): void
    {
        $entries = [];
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('persist')->willReturnCallback(
            static function (JournalEntry $entry) use (&$entries): void { $entries[] = $entry; },
        );

        $subject = new PfeSubject();
        $actor = new StaffUser();
        (new JournalService($em))->record($subject, 'Statut modifié', $actor, str_repeat('x', 510));

        self::assertCount(1, $entries);
        self::assertSame($subject, $entries[0]->getPfeSubject());
        self::assertSame($actor, $entries[0]->getActor());
        self::assertSame(500, strlen($entries[0]->getDetails()));
    }
}
