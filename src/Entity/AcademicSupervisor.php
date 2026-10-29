<?php

namespace App\Entity;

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

    public function __construct()
    {
        parent::__construct();
        $this->setRoles(['ROLE_ACADEMIC_SUPERVISOR']);
    }

    public function getDepartment(): ?string { return $this->department; }
    public function setDepartment(string $v): static { $this->department = $v; return $this; }

    public function getSpecialties(): ?string { return $this->specialties; }
    public function setSpecialties(?string $v): static { $this->specialties = $v; return $this; }

    public function getMaxStudents(): int { return $this->maxStudents; }
    public function setMaxStudents(int $v): static { $this->maxStudents = $v; return $this; }
}