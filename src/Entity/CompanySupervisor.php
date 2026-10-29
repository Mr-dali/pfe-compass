<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class CompanySupervisor extends User
{
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Company $company = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $jobTitle = null;

    public function __construct()
    {
        parent::__construct();
        $this->setRoles(['ROLE_COMPANY_SUPERVISOR']);
    }

    public function getCompany(): ?Company { return $this->company; }
    public function setCompany(?Company $v): static { $this->company = $v; return $this; }

    public function getJobTitle(): ?string { return $this->jobTitle; }
    public function setJobTitle(?string $v): static { $this->jobTitle = $v; return $this; }
}