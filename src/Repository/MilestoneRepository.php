<?php

namespace App\Repository;

use App\Entity\Milestone;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Milestone>
 */
class MilestoneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Milestone::class);
    }

    public function findByPfeSubject($pfeSubject): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.pfeSubject = :pfeSubject')
            ->setParameter('pfeSubject', $pfeSubject)
            ->orderBy('m.dueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.status = :status')
            ->setParameter('status', $status)
            ->orderBy('m.dueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOverdue(): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.status != :completed')
            ->andWhere('m.dueDate < :now')
            ->setParameter('completed', 'Completed')
            ->setParameter('now', new \DateTime())
            ->orderBy('m.dueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countByStatus(): array
    {
        return $this->createQueryBuilder('m')
            ->select('m.status, COUNT(m) as count')
            ->groupBy('m.status')
            ->getQuery()
            ->getResult();
    }

    public function getProgressByPfeSubject($pfeSubject): float
    {
        $milestones = $this->findByPfeSubject($pfeSubject);
        if (empty($milestones)) {
            return 0.0;
        }
        $completed = 0;
        foreach ($milestones as $m) {
            if ($m->getStatus() === 'Completed') {
                $completed++;
            }
        }
        return ($completed / count($milestones)) * 100;
    }
}
