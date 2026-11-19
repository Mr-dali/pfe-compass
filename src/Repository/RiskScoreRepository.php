<?php

namespace App\Repository;

use App\Entity\RiskScore;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RiskScore>
 */
class RiskScoreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RiskScore::class);
    }

    public function findByStudent($student): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.student = :student')
            ->setParameter('student', $student)
            ->orderBy('r.lastCalculatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAtRisk(int $threshold = 50): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.score >= :threshold')
            ->setParameter('threshold', $threshold)
            ->orderBy('r.score', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByRiskLevel(string $riskLevel): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.riskLevel = :riskLevel')
            ->setParameter('riskLevel', $riskLevel)
            ->orderBy('r.score', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getAverageScore(): float
    {
        $result = $this->createQueryBuilder('r')
            ->select('AVG(r.score) as avgScore')
            ->getQuery()
            ->getOneOrNullResult();
        return $result ? (float) $result['avgScore'] : 0.0;
    }

    public function countByRiskLevel(): array
    {
        return $this->createQueryBuilder('r')
            ->select('r.riskLevel, COUNT(r) as count')
            ->groupBy('r.riskLevel')
            ->getQuery()
            ->getResult();
    }

    public function findLatestByStudent($student): ?RiskScore
    {
        $result = $this->createQueryBuilder('r')
            ->andWhere('r.student = :student')
            ->setParameter('student', $student)
            ->orderBy('r.lastCalculatedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        return $result ?? null;
    }

    public function countAtRisk(int $threshold = 50): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.score >= :threshold')
            ->setParameter('threshold', $threshold)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
