<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class AcademicSupervisor extends User
{
    #[ORM\Column(length: 100)]
    private ?string $department = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $specialties = null;

    #[ORM\Column(type: 'smallint', options: ['default' => 8])]
    private int $maxStudents = 8;

    /** @var Collection<int, PfeSubject> */
    #[ORM\OneToMany(mappedBy: 'academicSupervisor', targetEntity: PfeSubject::class)]
    private Collection $pfeSubjects;

    public function __construct()
    {
        parent::__construct();
        $this->setRoles(['ROLE_ACADEMIC_SUPERVISOR']);
        $this->pfeSubjects = new ArrayCollection();
    }

    public function getPfeSubjects(): Collection { return $this->pfeSubjects; }
    public function addPfeSubject(PfeSubject $pfe): static
    {
        if (!$this->pfeSubjects->contains($pfe)) {
            $this->pfeSubjects->add($pfe);
            $pfe->setAcademicSupervisor($this);
        }
        return $this;
    }
    public function removePfeSubject(PfeSubject $pfe): static
    {
        if ($this->pfeSubjects->removeElement($pfe)) {
            if ($pfe->getAcademicSupervisor() === $this) {
                $pfe->setAcademicSupervisor(null);
            }
        }
        return $this;
    }

    public function getDepartment(): ?string { return $this->department; }
    public function setDepartment(string $v): static { $this->department = $v; return $this; }

    public function getSpecialties(): ?string { return $this->specialties; }
    public function setSpecialties(?string $v): static { $this->specialties = $v; return $this; }

    public function getMaxStudents(): int { return $this->maxStudents; }
    public function setMaxStudents(int $v): static { $this->maxStudents = $v; return $this; }
}