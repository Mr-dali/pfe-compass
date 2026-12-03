<?php

namespace App\Entity;

use App\Repository\OfferRepository;
use App\Enum\OfferStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OfferRepository::class)]
#[ORM\Table(name: 'offer')]
class Offer
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre de l\'offre est obligatoire.')]
    private ?string $title = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'La description est obligatoire.')]
    private ?string $description = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $requiredSkills = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $duration = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $location = null;

    #[ORM\Column(length: 50, enumType: OfferStatus::class)]
    private OfferStatus $status = OfferStatus::DRAFT;

    #[ORM\ManyToOne(inversedBy: 'offers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Company $company = null;

    #[ORM\OneToMany(mappedBy: 'offer', targetEntity: Application::class, orphanRemoval: true)]
    private Collection $applications;

    #[ORM\OneToMany(mappedBy: 'offer', targetEntity: OfferSkill::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $skills;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    public function __construct()
    {
        $this->applications = new ArrayCollection();
        $this->skills = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $v): static { $this->title = $v; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(string $v): static { $this->description = $v; return $this; }

    public function getRequiredSkills(): ?string { return $this->requiredSkills; }
    public function setRequiredSkills(?string $v): static { $this->requiredSkills = $v; return $this; }

    public function getSkillNames(): array
    {
        $names = [];
        foreach (preg_split('/[,;\r\n]+/', (string) $this->requiredSkills) ?: [] as $name) {
            $name = trim($name);
            if ($name !== '') {
                $names[strtolower($name)] = $name;
            }
        }
        foreach ($this->skills as $link) {
            $name = trim((string) $link->getSkill()?->getName());
            if ($name !== '') {
                $names[strtolower($name)] = $name;
            }
        }

        return array_values($names);
    }

    public function getDuration(): ?string { return $this->duration; }
    public function setDuration(?string $v): static { $this->duration = $v; return $this; }

    public function getLocation(): ?string { return $this->location; }
    public function setLocation(?string $v): static { $this->location = $v; return $this; }

    public function getStatus(): OfferStatus { return $this->status; }
    public function setStatus(OfferStatus $v): static { $this->status = $v; return $this; }

    public function getCompany(): ?Company { return $this->company; }
    public function setCompany(?Company $v): static { $this->company = $v; return $this; }

    public function getApplications(): Collection { return $this->applications; }

    public function getSkills(): Collection { return $this->skills; }
    public function addSkill(OfferSkill $skill): static { if (!$this->skills->contains($skill)) { $this->skills->add($skill); $skill->setOffer($this); } return $this; }
    public function removeSkill(OfferSkill $skill): static { $this->skills->removeElement($skill); return $this; }
    public function addApplication(Application $app): static
    {
        if (!$this->applications->contains($app)) {
            $this->applications->add($app);
            $app->setOffer($this);
        }
        return $this;
    }
    public function removeApplication(Application $app): static
    {
        if ($this->applications->removeElement($app)) {
            if ($app->getOffer() === $this) {
                $app->setOffer(null);
            }
        }
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeImmutable $v): static { $this->updatedAt = $v; return $this; }

    public function getDeletedAt(): ?\DateTimeImmutable { return $this->deletedAt; }
    public function setDeletedAt(?\DateTimeImmutable $v): static { $this->deletedAt = $v; return $this; }

    public function isDeleted(): bool { return $this->deletedAt !== null; }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            OfferStatus::DRAFT => 'bg-secondary',
            OfferStatus::PUBLISHED => 'bg-success',
            OfferStatus::CLOSED => 'bg-danger',
            OfferStatus::ARCHIVED => 'bg-dark',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            OfferStatus::DRAFT => 'Brouillon',
            OfferStatus::PUBLISHED => 'Publiée',
            OfferStatus::CLOSED => 'Fermée',
            OfferStatus::ARCHIVED => 'Archivée',
        };
    }
}
