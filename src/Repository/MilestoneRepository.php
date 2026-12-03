<?php

namespace App\Repository;

use App\Entity\Milestone;
use App\Entity\PfeSubject;
use App\Enum\MilestoneStatus;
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

    public function findByPfeSubject(PfeSubject $pfeSubject): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.pfeSubject = :pfeSubject')
            ->setParameter('pfeSubject', $pfeSubject)
            ->orderBy('m.dueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByStatus(MilestoneStatus $status): array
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
            ->andWhere('m.status = :status')
            ->andWhere('m.dueDate < :now')
            ->setParameter('status', MilestoneStatus::OVERDUE)
            ->setParameter('now', new \DateTimeImmutable('today'))
            ->orderBy('m.dueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Milestone> */
    public function findOpenPastDue(\DateTimeImmutable $today): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.status = :status')
            ->andWhere('m.dueDate < :today')
            ->setParameter('status', MilestoneStatus::OPEN)
            ->setParameter('today', $today)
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

    public function getProgressByPfeSubject(PfeSubject $pfeSubject): float
    {
        $milestones = $this->findByPfeSubject($pfeSubject);
        if (empty($milestones)) {
            return 0.0;
        }
        $completed = 0;
        foreach ($milestones as $m) {
            if ($m->getStatus() === MilestoneStatus::VALIDATED) {
                $completed++;
            }
        }
        return ($completed / count($milestones)) * 100;
    }
}
