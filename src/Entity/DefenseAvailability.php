<?php

namespace App\Entity;

use App\Repository\DefenseAvailabilityRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: DefenseAvailabilityRepository::class)]
#[ORM\Table(name: 'defense_availability')]
class DefenseAvailability
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank(message: 'La date est obligatoire.')]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(type: 'time')]
    #[Assert\NotBlank(message: 'L\'heure de début est obligatoire.')]
    private ?\DateTimeInterface $startTime = null;

    #[ORM\Column(type: 'time')]
    #[Assert\NotBlank(message: 'L\'heure de fin est obligatoire.')]
    private ?\DateTimeInterface $endTime = null;

    #[Assert\Callback]
    public function validateAvailability(ExecutionContextInterface $context): void
    {
        if ($this->date !== null && $this->date->format('Y-m-d') < (new \DateTimeImmutable('today'))->format('Y-m-d')) {
            $context->buildViolation('La date de disponibilité ne peut pas être passée.')
                ->atPath('date')
                ->addViolation();
        }

        if ($this->startTime !== null && $this->endTime !== null
            && $this->endTime->format('H:i:s') <= $this->startTime->format('H:i:s')) {
            $context->buildViolation('L’heure de fin doit être postérieure à l’heure de début.')
                ->atPath('endTime')
                ->addViolation();
        }
    }

    public function getId(): ?int { return $this->id; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $v): static { $this->user = $v; return $this; }

    public function getDate(): ?\DateTimeInterface { return $this->date; }
    public function setDate(?\DateTimeInterface $v): static { $this->date = $v; return $this; }

    public function getStartTime(): ?\DateTimeInterface { return $this->startTime; }
    public function setStartTime(?\DateTimeInterface $v): static { $this->startTime = $v; return $this; }

    public function getEndTime(): ?\DateTimeInterface { return $this->endTime; }
    public function setEndTime(?\DateTimeInterface $v): static { $this->endTime = $v; return $this; }

    public function getStartTimeFormatted(): string
    {
        return $this->startTime ? $this->startTime->format('H:i') : '';
    }

    public function getEndTimeFormatted(): string
    {
        return $this->endTime ? $this->endTime->format('H:i') : '';
    }
}
