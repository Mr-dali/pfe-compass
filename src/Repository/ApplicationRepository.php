<?php

namespace App\Repository;

use App\Entity\Application;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ApplicationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Application::class);
    }

    public function findByStatus(string $status): array
    {
        return $this->findBy(['status' => $status]);
    }

    public function findByStudent(\App\Entity\Student $student): array
    {
        return $this->findBy(['student' => $student], ['createdAt' => 'DESC']);
    }

    public function findByOffer(\App\Entity\Offer $offer): array
    {
        return $this->findBy(['offer' => $offer], ['createdAt' => 'DESC']);
    }

    public function countByStatus(): array
    {
        return $this->createQueryBuilder('a')
            ->select('a.status, COUNT(a.id) as count')
            ->groupBy('a.status')
            ->getQuery()
            ->getResult();
    }
}
