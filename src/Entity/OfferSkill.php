<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'offer_skill')]
#[ORM\UniqueConstraint(name: 'uniq_offer_skill', columns: ['offer_id', 'skill_id'])]
class OfferSkill
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'skills')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Offer $offer = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Skill $skill = null;

    public function getId(): ?int { return $this->id; }
    public function getOffer(): ?Offer { return $this->offer; }
    public function setOffer(?Offer $offer): static { $this->offer = $offer; return $this; }
    public function getSkill(): ?Skill { return $this->skill; }
    public function setSkill(?Skill $skill): static { $this->skill = $skill; return $this; }
}
