<?php

namespace App\Repository;

use App\Entity\DefenseAvailability;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DefenseAvailability>
 */
class DefenseAvailabilityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DefenseAvailability::class);
    }

    public function findByUser($user): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.user = :user')
            ->setParameter('user', $user)
            ->orderBy('d.date', 'ASC')
            ->addOrderBy('d.startTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByDate(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.date = :date')
            ->setParameter('date', $date)
            ->orderBy('d.startTime', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
