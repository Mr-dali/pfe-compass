<?php

namespace App\Entity;

use App\Repository\RiskScoreRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RiskScoreRepository::class)]
#[ORM\Table(name: 'risk_score')]
class RiskScore
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Student $student = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?PfeSubject $pfeSubject = null;

    #[ORM\Column(type: 'integer')]
    #[Assert\Range(min: 0, max: 100)]
    private int $score = 0;

    #[ORM\Column(length: 20, options: ['default' => 'Low'])]
    private string $riskLevel = 'Low';

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $riskFactors = [];

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $lastCalculatedAt;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->lastCalculatedAt = new \DateTime();
        $this->riskFactors = [];
    }

    public function getId(): ?int { return $this->id; }

    public function getStudent(): ?Student { return $this->student; }
    public function setStudent(?Student $v): static { $this->student = $v; return $this; }

    public function getPfeSubject(): ?PfeSubject { return $this->pfeSubject; }
    public function setPfeSubject(?PfeSubject $v): static { $this->pfeSubject = $v; return $this; }

    public function getScore(): int { return $this->score; }
    public function setScore(int $v): static { $this->score = $v; return $this; }

    public function getRiskLevel(): string { return $this->riskLevel; }
    public function setRiskLevel(string $v): static { $this->riskLevel = $v; return $this; }

    public function getRiskFactors(): ?array { return $this->riskFactors; }
    public function setRiskFactors(?array $v): static { $this->riskFactors = $v; return $this; }

    public function getLastCalculatedAt(): \DateTimeInterface { return $this->lastCalculatedAt; }
    public function setLastCalculatedAt(\DateTimeInterface $v): static { $this->lastCalculatedAt = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeImmutable $v): static { $this->updatedAt = $v; return $this; }

    public function getRiskLevelBadgeClass(): string
    {
        return match ($this->riskLevel) {
            'Low' => 'bg-success',
            'Medium' => 'bg-warning text-dark',
            'High' => 'bg-danger',
            'Critical' => 'bg-dark',
            default => 'bg-secondary',
        };
    }

    public function getRiskLevelLabel(): string
    {
        return match ($this->riskLevel) {
            'Low' => 'Faible',
            'Medium' => 'Moyen',
            'High' => 'Élevé',
            'Critical' => 'Critique',
            default => $this->riskLevel,
        };
    }

    public function getRiskLevelIcon(): string
    {
        return match ($this->riskLevel) {
            'Low' => 'bi-check-circle-fill',
            'Medium' => 'bi-exclamation-triangle-fill',
            'High' => 'bi-exclamation-octagon-fill',
            'Critical' => 'bi-x-octagon-fill',
            default => 'bi-question-circle-fill',
        };
    }

    public function getScoreColor(): string
    {
        if ($this->score <= 25) return '#22c55e';
        if ($this->score <= 50) return '#f59e0b';
        if ($this->score <= 75) return '#ef4444';
        return '#1a1a2e';
    }
}
