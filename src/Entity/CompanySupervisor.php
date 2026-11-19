<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class CompanySupervisor extends User
{
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Company $company = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $jobTitle = null;

    /** @var Collection<int, PfeSubject> */
    #[ORM\OneToMany(mappedBy: 'companySupervisor', targetEntity: PfeSubject::class)]
    private Collection $pfeSubjects;

    public function __construct()
    {
        parent::__construct();
        $this->setRoles(['ROLE_COMPANY_SUPERVISOR']);
        $this->pfeSubjects = new ArrayCollection();
    }

    public function getPfeSubjects(): Collection { return $this->pfeSubjects; }
    public function addPfeSubject(PfeSubject $pfe): static
    {
        if (!$this->pfeSubjects->contains($pfe)) {
            $this->pfeSubjects->add($pfe);
            $pfe->setCompanySupervisor($this);
        }
        return $this;
    }
    public function removePfeSubject(PfeSubject $pfe): static
    {
        if ($this->pfeSubjects->removeElement($pfe)) {
            if ($pfe->getCompanySupervisor() === $this) {
                $pfe->setCompanySupervisor(null);
            }
        }
        return $this;
    }

    public function getCompany(): ?Company { return $this->company; }
    public function setCompany(?Company $v): static { $this->company = $v; return $this; }

    public function getJobTitle(): ?string { return $this->jobTitle; }
    public function setJobTitle(?string $v): static { $this->jobTitle = $v; return $this; }
}