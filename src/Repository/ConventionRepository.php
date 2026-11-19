<?php

namespace App\Repository;

use App\Entity\Convention;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ConventionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Convention::class);
    }

    public function findByWorkflowPlace(string $place): array
    {
        return $this->findBy(['workflowPlace' => $place]);
    }

    public function findByStudent(\App\Entity\Student $student): array
    {
        return $this->findBy(['student' => $student], ['createdAt' => 'DESC']);
    }

    public function findByCompany(\App\Entity\Company $company): array
    {
        return $this->findBy(['company' => $company], ['createdAt' => 'DESC']);
    }

    public function countByWorkflowPlace(): array
    {
        return $this->createQueryBuilder('c')
            ->select('c.workflowPlace, COUNT(c.id) as count')
            ->groupBy('c.workflowPlace')
            ->getQuery()
            ->getResult();
    }
}
