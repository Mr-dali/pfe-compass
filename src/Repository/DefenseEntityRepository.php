<?php

namespace App\Repository;

use App\Entity\DefenseEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DefenseEntity>
 */
class DefenseEntityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DefenseEntity::class);
    }

    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.status = :status')
            ->setParameter('status', $status)
            ->orderBy('d.defenseDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByDate(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('DATE(d.defenseDate) = :date')
            ->setParameter('date', $date->format('Y-m-d'))
            ->orderBy('d.defenseDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countByStatus(): array
    {
        return $this->createQueryBuilder('d')
            ->select('d.status, COUNT(d) as count')
            ->groupBy('d.status')
            ->getQuery()
            ->getResult();
    }
}
