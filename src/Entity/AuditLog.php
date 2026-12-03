<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'audit_log')]
class AuditLog
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $actor = null;

    #[ORM\Column(length: 100)]
    private string $targetType;

    #[ORM\Column(length: 100)]
    private string $targetId;

    #[ORM\Column(length: 30)]
    private string $action;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $targetType = '', string $targetId = '', string $action = '')
    {
        $this->targetType = $targetType;
        $this->targetId = $targetId;
        $this->action = $action;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getActor(): ?User { return $this->actor; }
    public function setActor(?User $actor): static { $this->actor = $actor; return $this; }
    public function getTargetType(): string { return $this->targetType; }
    public function getTargetId(): string { return $this->targetId; }
    public function getAction(): string { return $this->action; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
