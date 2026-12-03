<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'agreement_validation')]
class AgreementValidation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'decisions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Convention $convention = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $actor = null;

    #[ORM\Column(length: 50)]
    private string $transition;

    #[ORM\Column(length: 50)]
    private string $fromPlace;

    #[ORM\Column(length: 50)]
    private string $toPlace;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $transition, string $fromPlace, string $toPlace, User $actor, ?string $comment = null)
    {
        $this->transition = $transition;
        $this->fromPlace = $fromPlace;
        $this->toPlace = $toPlace;
        $this->actor = $actor;
        $this->comment = $comment;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getConvention(): ?Convention { return $this->convention; }
    public function setConvention(Convention $convention): static { $this->convention = $convention; return $this; }

    public function getActor(): ?User { return $this->actor; }
    public function getTransition(): string { return $this->transition; }
    public function getFromPlace(): string { return $this->fromPlace; }
    public function getToPlace(): string { return $this->toPlace; }
    public function getComment(): ?string { return $this->comment; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
