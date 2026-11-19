<?php

namespace App\Repository;

use App\Entity\Deliverable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Deliverable>
 */
class DeliverableRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Deliverable::class);
    }

    public function findByMilestone($milestone): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.milestone = :milestone')
            ->setParameter('milestone', $milestone)
            ->orderBy('d.submittedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.status = :status')
            ->setParameter('status', $status)
            ->orderBy('d.submittedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findPendingEvaluation(): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.status IN (:statuses)')
            ->setParameter('statuses', ['Submitted', 'Under Review'])
            ->orderBy('d.submittedAt', 'DESC')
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
