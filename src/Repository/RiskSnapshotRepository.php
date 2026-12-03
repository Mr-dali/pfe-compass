<?php

namespace App\Repository;

use App\Entity\RiskScore;
use App\Entity\RiskSnapshot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<RiskSnapshot> */
class RiskSnapshotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RiskSnapshot::class);
    }

    /** @return RiskSnapshot[] */
    public function findByRiskScoreNewestFirst(RiskScore $riskScore): array
    {
        return $this->createQueryBuilder('snapshot')
            ->andWhere('snapshot.riskScore = :riskScore')
            ->setParameter('riskScore', $riskScore)
            ->orderBy('snapshot.calculatedAt', 'DESC')
            ->addOrderBy('snapshot.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
