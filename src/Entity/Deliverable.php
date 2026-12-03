<?php

namespace App\Entity;

use App\Enum\DeliverableStatus;
use App\Repository\DeliverableRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DeliverableRepository::class)]
#[ORM\Table(name: 'deliverable')]
#[ORM\UniqueConstraint(name: 'uniq_deliverable_milestone_version', columns: ['milestone_id', 'version'])]
class Deliverable
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre du livrable est obligatoire.')]
    private ?string $title = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255)]
    private ?string $filePath = null;

    #[ORM\Column(length: 255)]
    private ?string $fileName = null;

    #[ORM\Column(type: 'integer')]
    #[Assert\Positive]
    private int $version = 1;

    #[ORM\Column(length: 20, enumType: DeliverableStatus::class)]
    private DeliverableStatus $status = DeliverableStatus::SUBMITTED;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $evaluatorComments = null;

    #[ORM\Column(type: 'float', nullable: true)]
    #[Assert\Range(min: 0, max: 20, notInRangeMessage: 'La note doit être comprise entre 0 et 20.')]
    private ?float $score = null;

    #[ORM\ManyToOne(inversedBy: 'deliverables')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Milestone $milestone = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $evaluator = null;

    #[ORM\Column]
    private \DateTimeImmutable $submittedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $evaluatedAt = null;

    #[ORM\OneToMany(mappedBy: 'deliverable', targetEntity: Comment::class, orphanRemoval: true)]
    private Collection $comments;

    public function __construct()
    {
        $this->submittedAt = new \DateTimeImmutable();
        $this->comments = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $v): static { $this->title = $v; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }

    public function getFilePath(): ?string { return $this->filePath; }
    public function setFilePath(string $v): static { $this->filePath = $v; return $this; }

    public function getFileName(): ?string { return $this->fileName; }
    public function setFileName(string $v): static { $this->fileName = $v; return $this; }

    public function getVersion(): int { return $this->version; }
    public function setVersion(int $v): static { $this->version = $v; return $this; }

    public function getStatus(): DeliverableStatus { return $this->status; }
    public function setStatus(DeliverableStatus $v): static { $this->status = $v; return $this; }

    public function getEvaluator(): ?User { return $this->evaluator; }
    public function setEvaluator(?User $v): static { $this->evaluator = $v; return $this; }

    public function getEvaluatorComments(): ?string { return $this->evaluatorComments; }
    public function setEvaluatorComments(?string $v): static { $this->evaluatorComments = $v; return $this; }

    public function getScore(): ?float { return $this->score; }
    public function setScore(?float $v): static { $this->score = $v; return $this; }

    public function getMilestone(): ?Milestone { return $this->milestone; }
    public function setMilestone(?Milestone $v): static { $this->milestone = $v; return $this; }

    public function getSubmittedAt(): \DateTimeImmutable { return $this->submittedAt; }

    public function getEvaluatedAt(): ?\DateTimeImmutable { return $this->evaluatedAt; }
    public function setEvaluatedAt(?\DateTimeImmutable $v): static { $this->evaluatedAt = $v; return $this; }
    public function getComments(): Collection { return $this->comments; }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            DeliverableStatus::SUBMITTED => 'bg-info text-dark',
            DeliverableStatus::VALIDATED => 'bg-success',
            DeliverableStatus::REVISION_REQUESTED => 'bg-warning text-dark',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            DeliverableStatus::SUBMITTED => 'Soumis',
            DeliverableStatus::VALIDATED => 'Validé',
            DeliverableStatus::REVISION_REQUESTED => 'Correction demandée',
        };
    }
}
