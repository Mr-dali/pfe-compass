<?php

namespace App\Entity;

use App\Enum\MilestoneCategory;
use App\Enum\MilestoneStatus;
use App\Repository\MilestoneRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MilestoneRepository::class)]
#[ORM\Table(name: 'milestone')]
class Milestone
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, enumType: MilestoneCategory::class)]
    #[Assert\NotBlank(message: 'Le type de jalon est obligatoire.')]
    private ?MilestoneCategory $type = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre du jalon est obligatoire.')]
    private ?string $title = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 20, enumType: MilestoneStatus::class)]
    private MilestoneStatus $status = MilestoneStatus::PLANNED;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank(message: 'La date d\'échéance est obligatoire.')]
    private ?\DateTimeInterface $dueDate = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $completedDate = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\Range(min: 0, max: 100, notInRangeMessage: 'Le poids doit être compris entre 0 et 100.')]
    private ?int $weight = null;

    #[ORM\ManyToOne(inversedBy: 'milestones')]
    #[ORM\JoinColumn(nullable: false)]
    private ?PfeSubject $pfeSubject = null;

    /** @var Collection<int, Deliverable> */
    #[ORM\OneToMany(targetEntity: Deliverable::class, mappedBy: 'milestone', orphanRemoval: true)]
    private Collection $deliverables;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->deliverables = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getType(): ?MilestoneCategory { return $this->type; }
    public function setType(MilestoneCategory $v): static { $this->type = $v; return $this; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $v): static { $this->title = $v; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }

    public function getStatus(): MilestoneStatus { return $this->status; }
    public function setStatus(MilestoneStatus $v): static { $this->status = $v; return $this; }

    public function getWorkflowPlace(): string { return $this->status->value; }
    public function setWorkflowPlace(string $v): static { $this->status = MilestoneStatus::from($v); return $this; }

    public function getDueDate(): ?\DateTimeInterface { return $this->dueDate; }
    public function setDueDate(?\DateTimeInterface $v): static { $this->dueDate = $v; return $this; }

    public function getCompletedDate(): ?\DateTimeInterface { return $this->completedDate; }
    public function setCompletedDate(?\DateTimeInterface $v): static { $this->completedDate = $v; return $this; }

    public function getWeight(): ?int { return $this->weight; }
    public function setWeight(?int $v): static { $this->weight = $v; return $this; }

    public function getPfeSubject(): ?PfeSubject { return $this->pfeSubject; }
    public function setPfeSubject(?PfeSubject $v): static { $this->pfeSubject = $v; return $this; }

    public function getDeliverables(): Collection { return $this->deliverables; }
    public function addDeliverable(Deliverable $v): static
    {
        if (!$this->deliverables->contains($v)) {
            $this->deliverables->add($v);
            $v->setMilestone($this);
        }
        return $this;
    }
    public function removeDeliverable(Deliverable $v): static
    {
        if ($this->deliverables->removeElement($v)) {
            if ($v->getMilestone() === $this) {
                $v->setMilestone(null);
            }
        }
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeImmutable $v): static { $this->updatedAt = $v; return $this; }

    public function isOverdue(): bool
    {
        return $this->status === MilestoneStatus::OVERDUE
            || ($this->status === MilestoneStatus::OPEN
                && $this->dueDate !== null
                && $this->dueDate < new \DateTimeImmutable('today'));
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            MilestoneStatus::PLANNED => 'bg-secondary',
            MilestoneStatus::OPEN => 'bg-primary',
            MilestoneStatus::SUBMITTED => 'bg-info text-dark',
            MilestoneStatus::VALIDATED => 'bg-success',
            MilestoneStatus::REVISION_REQUESTED => 'bg-warning text-dark',
            MilestoneStatus::OVERDUE => 'bg-danger',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            MilestoneStatus::PLANNED => 'Planifié',
            MilestoneStatus::OPEN => 'Ouvert',
            MilestoneStatus::SUBMITTED => 'Soumis',
            MilestoneStatus::VALIDATED => 'Validé',
            MilestoneStatus::REVISION_REQUESTED => 'Correction demandée',
            MilestoneStatus::OVERDUE => 'En retard',
        };
    }

    public function getTypeLabel(): string
    {
        return match ($this->type) {
            MilestoneCategory::LITERATURE_REVIEW => 'Revue de littérature',
            MilestoneCategory::DESIGN => 'Conception',
            MilestoneCategory::IMPLEMENTATION => 'Implémentation',
            MilestoneCategory::FINAL_REPORT => 'Rapport final',
            null => '',
        };
    }
}
