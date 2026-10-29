<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Student extends User
{
    #[ORM\Column(length: 20, unique: true)]
    private ?string $studentNumber = null;

    #[ORM\Column(length: 20)]
    private string $level = 'ING-3';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Track $track = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $bio = null;

    public function __construct()
    {
        parent::__construct();
        $this->setRoles(['ROLE_STUDENT']);
    }

    public function getStudentNumber(): ?string { return $this->studentNumber; }
    public function setStudentNumber(string $v): static { $this->studentNumber = $v; return $this; }

    public function getLevel(): string { return $this->level; }
    public function setLevel(string $v): static { $this->level = $v; return $this; }

    public function getTrack(): ?Track { return $this->track; }
    public function setTrack(?Track $v): static { $this->track = $v; return $this; }

    public function getBio(): ?string { return $this->bio; }
    public function setBio(?string $v): static { $this->bio = $v; return $this; }
}