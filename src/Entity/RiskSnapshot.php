<?php

namespace App\Entity;

use App\Repository\RiskSnapshotRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RiskSnapshotRepository::class)]
#[ORM\Table(name: 'risk_snapshot')]
#[ORM\Index(name: 'idx_risk_snapshot_student_time', columns: ['student_id', 'calculated_at'])]
class RiskSnapshot
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Student $student;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?PfeSubject $pfeSubject;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private RiskScore $riskScore;

    #[ORM\Column(type: 'smallint')]
    private int $score;

    #[ORM\Column(length: 20)]
    private string $riskLevel;

    #[ORM\Column(type: 'json')]
    private array $riskFactors;

    #[ORM\Column]
    private \DateTimeImmutable $calculatedAt;

    public function __construct(
        Student $student,
        ?PfeSubject $pfeSubject,
        RiskScore $riskScore,
        int $score,
        string $riskLevel,
        array $riskFactors,
        \DateTimeImmutable $calculatedAt,
    ) {
        $this->student = $student;
        $this->pfeSubject = $pfeSubject;
        $this->riskScore = $riskScore;
        $this->score = $score;
        $this->riskLevel = $riskLevel;
        $this->riskFactors = $riskFactors;
        $this->calculatedAt = $calculatedAt;
    }

    public function getId(): ?int { return $this->id; }
    public function getStudent(): Student { return $this->student; }
    public function getPfeSubject(): ?PfeSubject { return $this->pfeSubject; }
    public function getRiskScore(): RiskScore { return $this->riskScore; }
    public function getScore(): int { return $this->score; }
    public function getRiskLevel(): string { return $this->riskLevel; }
    public function getRiskFactors(): array { return $this->riskFactors; }
    public function getCalculatedAt(): \DateTimeImmutable { return $this->calculatedAt; }
}
