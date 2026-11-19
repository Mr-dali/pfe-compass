<?php

namespace App\Entity;

use App\Repository\NotificationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NotificationRepository::class)]
#[ORM\Table(name: 'notification')]
class Notification
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 50)]
    private string $type = 'info';

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(type: 'text')]
    private string $message;

    #[ORM\Column(type: 'boolean')]
    private bool $isRead = false;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $relatedEntity = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $relatedId = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $v): static { $this->user = $v; return $this; }

    public function getType(): string { return $this->type; }
    public function setType(string $v): static { $this->type = $v; return $this; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $v): static { $this->title = $v; return $this; }

    public function getMessage(): string { return $this->message; }
    public function setMessage(string $v): static { $this->message = $v; return $this; }

    public function isRead(): bool { return $this->isRead; }
    public function setRead(bool $v): static { $this->isRead = $v; return $this; }

    public function getRelatedEntity(): ?string { return $this->relatedEntity; }
    public function setRelatedEntity(?string $v): static { $this->relatedEntity = $v; return $this; }

    public function getRelatedId(): ?int { return $this->relatedId; }
    public function setRelatedId(?int $v): static { $this->relatedId = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getTypeIcon(): string
    {
        return match ($this->type) {
            'pfe_assigned' => 'bi-file-earmark-text',
            'pfe_status' => 'bi-arrow-repeat',
            'milestone_due' => 'bi-flag',
            'defense_scheduled' => 'bi-megaphone',
            'application' => 'bi-envelope-paper',
            'convention' => 'bi-file-earmark-check',
            'risk_alert' => 'bi-exclamation-triangle',
            default => 'bi-bell',
        };
    }

    public function getTypeColor(): string
    {
        return match ($this->type) {
            'risk_alert' => '#ef4444',
            'milestone_due' => '#f59e0b',
            'defense_scheduled' => '#9333ea',
            'application' => '#3159a5',
            'convention' => '#22c55e',
            default => '#3159a5',
        };
    }
}
