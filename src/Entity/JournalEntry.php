<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\String\UnicodeString;

#[ORM\Entity]
#[ORM\Table(name: 'journal_entry')]
class JournalEntry
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'journalEntries')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?PfeSubject $pfeSubject = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $actor = null;

    #[ORM\Column(name: 'event_name', length: 100)]
    private string $event;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $details = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $event = '')
    {
        $this->event = $event;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getPfeSubject(): ?PfeSubject { return $this->pfeSubject; }
    public function setPfeSubject(?PfeSubject $subject): static { $this->pfeSubject = $subject; return $this; }
    public function getActor(): ?User { return $this->actor; }
    public function setActor(?User $actor): static { $this->actor = $actor; return $this; }
    public function getEvent(): string { return $this->event; }
    public function setEvent(string $event): static { $this->event = $event; return $this; }
    public function getDetails(): ?string { return $this->details; }
    public function setDetails(?string $details): static { $this->details = $details === null ? null : (new UnicodeString(trim($details)))->slice(0, 500)->toString(); return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
