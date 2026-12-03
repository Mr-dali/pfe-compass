<?php

namespace App\Entity;

use App\Repository\StudentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StudentRepository::class)]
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

    #[ORM\OneToMany(mappedBy: 'student', targetEntity: PfeSubject::class, orphanRemoval: true)]
    private Collection $pfeSubjects;

    #[ORM\OneToMany(mappedBy: 'student', targetEntity: StudentSkill::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $skills;

    public function __construct()
    {
        parent::__construct();
        $this->setRoles(['ROLE_STUDENT']);
        $this->pfeSubjects = new ArrayCollection();
        $this->skills = new ArrayCollection();
    }

    public function getStudentNumber(): ?string { return $this->studentNumber; }
    public function setStudentNumber(string $v): static { $this->studentNumber = $v; return $this; }

    public function getLevel(): string { return $this->level; }
    public function setLevel(string $v): static { $this->level = $v; return $this; }

    public function getTrack(): ?Track { return $this->track; }
    public function setTrack(?Track $v): static { $this->track = $v; return $this; }

    public function getBio(): ?string { return $this->bio; }
    public function setBio(?string $v): static { $this->bio = $v; return $this; }

    public function getPfeSubjects(): Collection { return $this->pfeSubjects; }
    public function addPfeSubject(PfeSubject $pfe): static { if (!$this->pfeSubjects->contains($pfe)) { $this->pfeSubjects->add($pfe); $pfe->setStudent($this); } return $this; }
    public function removePfeSubject(PfeSubject $pfe): static { if ($this->pfeSubjects->removeElement($pfe)) { if ($pfe->getStudent() === $this) { $pfe->setStudent(null); } } return $this; }

    public function getSkills(): Collection { return $this->skills; }
    public function addSkill(StudentSkill $skill): static { if (!$this->skills->contains($skill)) { $this->skills->add($skill); $skill->setStudent($this); } return $this; }
    public function removeSkill(StudentSkill $skill): static { $this->skills->removeElement($skill); return $this; }
}