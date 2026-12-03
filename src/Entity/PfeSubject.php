<?php

namespace App\Entity;

use App\Repository\PfeSubjectRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PfeSubjectRepository::class)]
#[ORM\Table(name: 'pfe_subject')]
class PfeSubject
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre du PFE est obligatoire.')]
    private ?string $title = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $subjectCode = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 50, options: ['default' => 'Proposed'])]
    private string $status = 'Proposed';

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $startDate = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $endDate = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $defenseDate = null;

    #[ORM\ManyToOne(inversedBy: 'pfeSubjects')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Student $student = null;

    #[ORM\ManyToOne(inversedBy: 'pfeSubjects')]
    #[ORM\JoinColumn(nullable: true)]
    private ?AcademicSupervisor $academicSupervisor = null;

    #[ORM\ManyToOne(inversedBy: 'pfeSubjects')]
    #[ORM\JoinColumn(nullable: true)]
    private ?CompanySupervisor $companySupervisor = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Company $company = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $evaluation = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $grade = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /** @var Collection<int, Milestone> */
    #[ORM\OneToMany(targetEntity: Milestone::class, mappedBy: 'pfeSubject', orphanRemoval: true)]
    private Collection $milestones;

    /** @var Collection<int, DefenseEntity> */
    #[ORM\OneToMany(targetEntity: DefenseEntity::class, mappedBy: 'pfeSubject', orphanRemoval: true)]
    private Collection $defenses;

    #[ORM\OneToMany(mappedBy: 'pfeSubject', targetEntity: Comment::class, orphanRemoval: true)]
    private Collection $comments;

    #[ORM\OneToMany(mappedBy: 'pfeSubject', targetEntity: JournalEntry::class, orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $journalEntries;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->milestones = new ArrayCollection();
        $this->defenses = new ArrayCollection();
        $this->comments = new ArrayCollection();
        $this->journalEntries = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $v): static { $this->title = $v; return $this; }

    public function getSubjectCode(): ?string { return $this->subjectCode; }
    public function setSubjectCode(?string $v): static { $this->subjectCode = $v; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $v): static { $this->status = $v; return $this; }

    public function getStartDate(): ?\DateTimeInterface { return $this->startDate; }
    public function setStartDate(?\DateTimeInterface $v): static { $this->startDate = $v; return $this; }

    public function getEndDate(): ?\DateTimeInterface { return $this->endDate; }
    public function setEndDate(?\DateTimeInterface $v): static { $this->endDate = $v; return $this; }

    public function getDefenseDate(): ?\DateTimeInterface { return $this->defenseDate; }
    public function setDefenseDate(?\DateTimeInterface $v): static { $this->defenseDate = $v; return $this; }

    public function getStudent(): ?Student { return $this->student; }
    public function setStudent(?Student $v): static { $this->student = $v; return $this; }

    public function getAcademicSupervisor(): ?AcademicSupervisor { return $this->academicSupervisor; }
    public function setAcademicSupervisor(?AcademicSupervisor $v): static { $this->academicSupervisor = $v; return $this; }

    public function getCompanySupervisor(): ?CompanySupervisor { return $this->companySupervisor; }
    public function setCompanySupervisor(?CompanySupervisor $v): static { $this->companySupervisor = $v; return $this; }

    public function getCompany(): ?Company { return $this->company; }
    public function setCompany(?Company $v): static { $this->company = $v; return $this; }

    public function getEvaluation(): ?string { return $this->evaluation; }
    public function setEvaluation(?string $v): static { $this->evaluation = $v; return $this; }

    public function getGrade(): ?string { return $this->grade; }
    public function setGrade(?string $v): static { $this->grade = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeImmutable $v): static { $this->updatedAt = $v; return $this; }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            'Proposed' => 'bg-warning text-dark',
            'Approved' => 'bg-info text-dark',
            'In Progress' => 'bg-primary',
            'Under Review' => 'bg-secondary',
            'Completed' => 'bg-success',
            'Cancelled' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'Proposed' => 'Proposé',
            'Approved' => 'Approuvé',
            'In Progress' => 'En cours',
            'Under Review' => 'En révision',
            'Completed' => 'Terminé',
            'Cancelled' => 'Annulé',
            default => $this->status,
        };
    }

    public function getMilestones(): Collection { return $this->milestones; }
    public function addMilestone(Milestone $v): static
    {
        if (!$this->milestones->contains($v)) {
            $this->milestones->add($v);
            $v->setPfeSubject($this);
        }
        return $this;
    }
    public function removeMilestone(Milestone $v): static
    {
        if ($this->milestones->removeElement($v)) {
            if ($v->getPfeSubject() === $this) {
                $v->setPfeSubject(null);
            }
        }
        return $this;
    }

    public function getDefenses(): Collection { return $this->defenses; }
    public function addDefense(DefenseEntity $v): static
    {
        if (!$this->defenses->contains($v)) {
            $this->defenses->add($v);
            if ($v->getPfeSubject() !== $this) {
                $v->setPfeSubject($this);
            }
        }
        return $this;
    }
    public function removeDefense(DefenseEntity $v): static
    {
        if ($this->defenses->removeElement($v) && $v->getPfeSubject() === $this) {
            $v->setPfeSubject(null);
        }
        return $this;
    }

    public function getComments(): Collection { return $this->comments; }
    public function getJournalEntries(): Collection { return $this->journalEntries; }
}
