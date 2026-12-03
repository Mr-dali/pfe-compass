<?php

namespace App\Repository;

use App\Entity\AcademicPeriod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class AcademicPeriodRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AcademicPeriod::class);
    }

    public function findCurrent(): ?AcademicPeriod
    {
        return $this->findOneBy(['isCurrent' => true]);
    }
}
