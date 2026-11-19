<?php

namespace App\Entity;

use App\Repository\DefenseEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DefenseEntityRepository::class)]
#[ORM\Table(name: 'defense')]
class DefenseEntity
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'defenses')]
    #[ORM\JoinColumn(nullable: false)]
    private ?PfeSubject $pfeSubject = null;

    #[ORM\Column(type: 'datetime')]
    #[Assert\NotBlank(message: 'La date de soutenance est obligatoire.')]
    private ?\DateTimeInterface $defenseDate = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?DefenseRoom $defenseRoom = null;

    /** @var Collection<int, User> */
    #[ORM\ManyToMany(targetEntity: User::class)]
    #[ORM\JoinTable(name: 'defense_jury')]
    private Collection $juryMembers;

    #[ORM\Column(length: 20, options: ['default' => 'Scheduled'])]
    private string $status = 'Scheduled';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->juryMembers = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getPfeSubject(): ?PfeSubject { return $this->pfeSubject; }
    public function setPfeSubject(?PfeSubject $v): static { $this->pfeSubject = $v; return $this; }

    public function getDefenseDate(): ?\DateTimeInterface { return $this->defenseDate; }
    public function setDefenseDate(?\DateTimeInterface $v): static { $this->defenseDate = $v; return $this; }

    public function getDefenseRoom(): ?DefenseRoom { return $this->defenseRoom; }
    public function setDefenseRoom(?DefenseRoom $v): static { $this->defenseRoom = $v; return $this; }

    public function getJuryMembers(): Collection { return $this->juryMembers; }
    public function addJuryMember(User $v): static
    {
        if (!$this->juryMembers->contains($v)) {
            $this->juryMembers->add($v);
        }
        return $this;
    }
    public function removeJuryMember(User $v): static
    {
        $this->juryMembers->removeElement($v);
        return $this;
    }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $v): static { $this->status = $v; return $this; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $v): static { $this->notes = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            'Scheduled' => 'bg-primary',
            'Confirmed' => 'bg-success',
            'Completed' => 'bg-info text-dark',
            'Cancelled' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'Scheduled' => 'Planifiée',
            'Confirmed' => 'Confirmée',
            'Completed' => 'Terminée',
            'Cancelled' => 'Annulée',
            default => $this->status,
        };
    }

    public function getStudent(): ?Student
    {
        return $this->pfeSubject ? $this->pfeSubject->getStudent() : null;
    }
}
