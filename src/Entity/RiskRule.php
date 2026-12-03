<?php

namespace App\Entity;

use App\Repository\RiskRuleRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RiskRuleRepository::class)]
#[ORM\Table(name: 'risk_rule')]
class RiskRule
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40, unique: true)]
    private string $code;

    #[ORM\Column(length: 120)]
    private string $label;

    #[ORM\Column(type: 'smallint')]
    private int $weight;

    #[ORM\Column(type: 'text')]
    private string $description;

    #[ORM\Column(options: ['default' => true])]
    private bool $enabled = true;

    public function __construct(string $code, string $label, int $weight, string $description)
    {
        $this->code = $code;
        $this->label = $label;
        $this->weight = $weight;
        $this->description = $description;
    }

    public function getId(): ?int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function getLabel(): string { return $this->label; }
    public function getWeight(): int { return $this->weight; }
    public function setWeight(int $weight): static { $this->weight = $weight; return $this; }
    public function getDescription(): string { return $this->description; }
    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $enabled): static { $this->enabled = $enabled; return $this; }
}
