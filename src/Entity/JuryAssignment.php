<?php

namespace App\Entity;

use App\Enum\JuryRole;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'defense_jury_assignment')]
#[ORM\UniqueConstraint(name: 'uniq_jury_defense_role', fields: ['defense', 'role'])]
#[ORM\UniqueConstraint(name: 'uniq_jury_defense_user', fields: ['defense', 'user'])]
class JuryAssignment
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'juryAssignments')]
    #[ORM\JoinColumn(name: 'defense_id', nullable: false, onDelete: 'CASCADE')]
    private ?DefenseEntity $defense = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 32, enumType: JuryRole::class)]
    private JuryRole $role;

    public function __construct(User $user, JuryRole $role)
    {
        $this->user = $user;
        $this->role = $role;
    }

    public function getId(): ?int { return $this->id; }
    public function getDefense(): ?DefenseEntity { return $this->defense; }
    public function setDefense(?DefenseEntity $defense): static { $this->defense = $defense; return $this; }
    public function getUser(): ?User { return $this->user; }
    public function getRole(): JuryRole { return $this->role; }
}
