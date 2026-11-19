<?php

namespace App\Entity;

use App\Repository\DefenseRoomRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DefenseRoomRepository::class)]
#[ORM\Table(name: 'defense_room')]
class DefenseRoom
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom de la salle est obligatoire.')]
    private ?string $name = null;

    #[ORM\Column(type: 'integer')]
    #[Assert\Positive]
    private int $capacity = 10;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $building = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    public function getId(): ?int { return $this->id; }

    public function getName(): ?string { return $this->name; }
    public function setName(string $v): static { $this->name = $v; return $this; }

    public function getCapacity(): int { return $this->capacity; }
    public function setCapacity(int $v): static { $this->capacity = $v; return $this; }

    public function getBuilding(): ?string { return $this->building; }
    public function setBuilding(?string $v): static { $this->building = $v; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }
}
