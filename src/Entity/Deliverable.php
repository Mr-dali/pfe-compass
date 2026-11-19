<?php

namespace App\Entity;

use App\Repository\DeliverableRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DeliverableRepository::class)]
#[ORM\Table(name: 'deliverable')]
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
    #[Assert\NotBlank(message: 'Le fichier est obligatoire.')]
    private ?string $filePath = null;

    #[ORM\Column(length: 100)]
    private ?string $fileName = null;

    #[ORM\Column(type: 'integer')]
    private int $version = 1;

    #[ORM\Column(length: 20, options: ['default' => 'Submitted'])]
    private string $status = 'Submitted';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $evaluatorComments = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $score = null;

    #[ORM\ManyToOne(inversedBy: 'deliverables')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Milestone $milestone = null;

    #[ORM\Column]
    private \DateTimeImmutable $submittedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $evaluatedAt = null;

    public function __construct()
    {
        $this->submittedAt = new \DateTimeImmutable();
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

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $v): static { $this->status = $v; return $this; }

    public function getEvaluatorComments(): ?string { return $this->evaluatorComments; }
    public function setEvaluatorComments(?string $v): static { $this->evaluatorComments = $v; return $this; }

    public function getScore(): ?float { return $this->score; }
    public function setScore(?float $v): static { $this->score = $v; return $this; }

    public function getMilestone(): ?Milestone { return $this->milestone; }
    public function setMilestone(?Milestone $v): static { $this->milestone = $v; return $this; }

    public function getSubmittedAt(): \DateTimeImmutable { return $this->submittedAt; }

    public function getEvaluatedAt(): ?\DateTimeImmutable { return $this->evaluatedAt; }
    public function setEvaluatedAt(?\DateTimeImmutable $v): static { $this->evaluatedAt = $v; return $this; }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            'Submitted' => 'bg-info text-dark',
            'Approved' => 'bg-success',
            'Rejected' => 'bg-danger',
            'Under Review' => 'bg-warning text-dark',
            default => 'bg-secondary',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'Submitted' => 'Soumis',
            'Approved' => 'Approuvé',
            'Rejected' => 'Rejeté',
            'Under Review' => 'En révision',
            default => $this->status,
        };
    }
}
