<?php

namespace App\Entity;

use App\Repository\ApplicationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ApplicationRepository::class)]
class Application
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Student $student = null;

    #[ORM\ManyToOne(inversedBy: 'applications')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Offer $offer = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\NotBlank(message: 'La lettre de motivation est obligatoire.')]
    private ?string $motivation = null;

    #[ORM\Column(length: 50, options: ['default' => 'Pending'])]
    private string $status = 'Pending';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getStudent(): ?Student { return $this->student; }
    public function setStudent(?Student $v): static { $this->student = $v; return $this; }

    public function getOffer(): ?Offer { return $this->offer; }
    public function setOffer(?Offer $v): static { $this->offer = $v; return $this; }

    public function getMotivation(): ?string { return $this->motivation; }
    public function setMotivation(?string $v): static { $this->motivation = $v; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $v): static { $this->status = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            'Pending' => 'bg-warning text-dark',
            'Accepted' => 'bg-success',
            'Rejected' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'Pending' => 'En attente',
            'Accepted' => 'Acceptée',
            'Rejected' => 'Refusée',
            default => $this->status,
        };
    }
}
