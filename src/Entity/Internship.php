<?php

namespace App\Entity;

use App\Enum\InternshipStatus;
use App\Repository\InternshipRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InternshipRepository::class)]
#[ORM\Table(name: 'internship')]
#[ORM\UniqueConstraint(name: 'uniq_internship_student_period', columns: ['student_id', 'academic_period_id'])]
class Internship
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Student $student = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Offer $offer = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?AcademicPeriod $academicPeriod = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    private ?Application $application = null;

    #[ORM\OneToOne(mappedBy: 'internship', targetEntity: Convention::class)]
    private ?Convention $convention = null;

    #[ORM\Column(length: 40, enumType: InternshipStatus::class)]
    private InternshipStatus $status = InternshipStatus::AWAITING_AGREEMENT;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStudent(): ?Student
    {
        return $this->student;
    }

    public function setStudent(Student $student): static
    {
        $this->student = $student;

        return $this;
    }

    public function getOffer(): ?Offer
    {
        return $this->offer;
    }

    public function setOffer(Offer $offer): static
    {
        $this->offer = $offer;

        return $this;
    }

    public function getAcademicPeriod(): ?AcademicPeriod
    {
        return $this->academicPeriod;
    }

    public function setAcademicPeriod(AcademicPeriod $academicPeriod): static
    {
        $this->academicPeriod = $academicPeriod;

        return $this;
    }

    public function getApplication(): ?Application
    {
        return $this->application;
    }

    public function setApplication(Application $application): static
    {
        $this->application = $application;

        return $this;
    }

    public function getConvention(): ?Convention
    {
        return $this->convention;
    }

    public function setConvention(?Convention $convention): static
    {
        $this->convention = $convention;

        return $this;
    }

    public function getStatus(): InternshipStatus
    {
        return $this->status;
    }

    public function setStatus(InternshipStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
