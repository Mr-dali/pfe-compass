<?php

namespace App\Service;

use App\Entity\JournalEntry;
use App\Entity\PfeSubject;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class JournalService
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function record(PfeSubject $subject, string $event, ?User $actor = null, ?string $details = null): void
    {
        $entry = (new JournalEntry($event))
            ->setPfeSubject($subject)
            ->setActor($actor)
            ->setDetails($details);
        $this->entityManager->persist($entry);
    }
}
