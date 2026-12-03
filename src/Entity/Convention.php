<?php

namespace App\Entity;

use App\Repository\ConventionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ConventionRepository::class)]
class Convention
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre de la convention est obligatoire.')]
    private ?string $title = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Le contenu de la convention est obligatoire.')]
    private ?string $content = null;

    #[ORM\Column(length: 50, options: ['default' => 'draft'])]
    private string $workflowPlace = 'draft';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $companyComments = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $academicComments = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $adminComments = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $companyValidatedAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $academicValidatedAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $adminValidatedAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $signedAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Student $student = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Company $company = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?AcademicSupervisor $academicSupervisor = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?CompanySupervisor $companySupervisor = null;

    #[ORM\OneToOne(inversedBy: 'convention')]
    #[ORM\JoinColumn(nullable: true, unique: true, onDelete: 'SET NULL')]
    private ?Internship $internship = null;

    /** @var Collection<int, AgreementValidation> */
    #[ORM\OneToMany(mappedBy: 'convention', targetEntity: AgreementValidation::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $decisions;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $startDate = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $endDate = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->decisions = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $v): static { $this->title = $v; return $this; }

    public function getContent(): ?string { return $this->content; }
    public function setContent(string $v): static { $this->content = $v; return $this; }

    public function getWorkflowPlace(): string { return $this->workflowPlace; }
    public function setWorkflowPlace(string $v): static { $this->workflowPlace = $v; return $this; }

    public function getCompanyComments(): ?string { return $this->companyComments; }
    public function setCompanyComments(?string $v): static { $this->companyComments = $v; return $this; }

    public function getAcademicComments(): ?string { return $this->academicComments; }
    public function setAcademicComments(?string $v): static { $this->academicComments = $v; return $this; }

    public function getAdminComments(): ?string { return $this->adminComments; }
    public function setAdminComments(?string $v): static { $this->adminComments = $v; return $this; }

    public function getCompanyValidatedAt(): ?\DateTimeInterface { return $this->companyValidatedAt; }
    public function setCompanyValidatedAt(?\DateTimeInterface $v): static { $this->companyValidatedAt = $v; return $this; }

    public function getAcademicValidatedAt(): ?\DateTimeInterface { return $this->academicValidatedAt; }
    public function setAcademicValidatedAt(?\DateTimeInterface $v): static { $this->academicValidatedAt = $v; return $this; }

    public function getAdminValidatedAt(): ?\DateTimeInterface { return $this->adminValidatedAt; }
    public function setAdminValidatedAt(?\DateTimeInterface $v): static { $this->adminValidatedAt = $v; return $this; }

    public function getSignedAt(): ?\DateTimeInterface { return $this->signedAt; }
    public function setSignedAt(?\DateTimeInterface $v): static { $this->signedAt = $v; return $this; }

    public function getStudent(): ?Student { return $this->student; }
    public function setStudent(?Student $v): static { $this->student = $v; return $this; }

    public function getCompany(): ?Company { return $this->company; }
    public function setCompany(?Company $v): static { $this->company = $v; return $this; }

    public function getAcademicSupervisor(): ?AcademicSupervisor { return $this->academicSupervisor; }
    public function setAcademicSupervisor(?AcademicSupervisor $v): static { $this->academicSupervisor = $v; return $this; }

    public function getCompanySupervisor(): ?CompanySupervisor { return $this->companySupervisor; }
    public function setCompanySupervisor(?CompanySupervisor $v): static { $this->companySupervisor = $v; return $this; }

    public function getInternship(): ?Internship { return $this->internship; }
    public function setInternship(?Internship $internship): static
    {
        $this->internship = $internship;
        if ($internship !== null && $internship->getConvention() !== $this) {
            $internship->setConvention($this);
        }

        return $this;
    }

    /** @return Collection<int, AgreementValidation> */
    public function getDecisions(): Collection { return $this->decisions; }

    public function addDecision(AgreementValidation $decision): static
    {
        if (!$this->decisions->contains($decision)) {
            $this->decisions->add($decision);
            $decision->setConvention($this);
        }

        return $this;
    }

    public function getStartDate(): ?\DateTimeInterface { return $this->startDate; }
    public function setStartDate(?\DateTimeInterface $v): static { $this->startDate = $v; return $this; }

    public function getEndDate(): ?\DateTimeInterface { return $this->endDate; }
    public function setEndDate(?\DateTimeInterface $v): static { $this->endDate = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeImmutable $v): static { $this->updatedAt = $v; return $this; }

    public function getStatusBadgeClass(): string
    {
        return match ($this->workflowPlace) {
            'draft' => 'bg-secondary',
            'submitted' => 'bg-warning text-dark',
            'company_approved' => 'bg-info text-dark',
            'academic_approved' => 'bg-primary',
            'validated' => 'bg-success',
            'cancelled' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->workflowPlace) {
            'draft' => 'Brouillon',
            'submitted' => 'Soumise',
            'company_approved' => 'Validée par l\'entreprise',
            'academic_approved' => 'Validée par l\'académique',
            'validated' => 'Validée',
            'cancelled' => 'Annulée',
            default => $this->workflowPlace,
        };
    }

    public function isSigned(): bool
    {
        return $this->workflowPlace === 'validated';
    }

    public function isRejected(): bool
    {
        return $this->workflowPlace === 'cancelled';
    }
}
