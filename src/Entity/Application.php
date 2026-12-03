<?php

namespace App\Entity;

use App\Repository\ApplicationRepository;
use App\Enum\ApplicationStatus;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ApplicationRepository::class)]
#[ORM\Table(name: 'application')]
#[ORM\UniqueConstraint(name: 'uniq_application_student_offer', columns: ['student_id', 'offer_id'])]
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

    #[ORM\Column(length: 50, enumType: ApplicationStatus::class)]
    private ApplicationStatus $status = ApplicationStatus::SUBMITTED;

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

    public function getStatus(): ApplicationStatus { return $this->status; }
    public function setStatus(ApplicationStatus $v): static { $this->status = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            ApplicationStatus::SUBMITTED => 'bg-warning text-dark',
            ApplicationStatus::ACCEPTED => 'bg-success',
            ApplicationStatus::REJECTED => 'bg-danger',
            ApplicationStatus::WITHDRAWN => 'bg-secondary',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            ApplicationStatus::SUBMITTED => 'En attente',
            ApplicationStatus::ACCEPTED => 'Acceptée',
            ApplicationStatus::REJECTED => 'Refusée',
            ApplicationStatus::WITHDRAWN => 'Retirée',
        };
    }
}
