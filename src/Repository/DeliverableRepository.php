<?php

namespace App\Repository;

use App\Entity\Deliverable;
use App\Entity\Milestone;
use App\Enum\DeliverableStatus;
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

    public function findByMilestone(Milestone $milestone): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.milestone = :milestone')
            ->setParameter('milestone', $milestone)
            ->orderBy('d.submittedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByStatus(DeliverableStatus $status): array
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
            ->andWhere('d.status = :status')
            ->setParameter('status', DeliverableStatus::SUBMITTED)
            ->orderBy('d.submittedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function nextVersion(Milestone $milestone): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COALESCE(MAX(d.version), 0)')
            ->andWhere('d.milestone = :milestone')
            ->setParameter('milestone', $milestone)
            ->getQuery()
            ->getSingleScalarResult() + 1;
    }

    /** @return list<Deliverable> */
    public function findLegacyPublicFiles(): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.filePath LIKE :prefix')
            ->setParameter('prefix', 'uploads/deliverables/%')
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
