<?php

namespace App\Repository;

use App\Entity\Application;
use App\Entity\Company;
use App\Entity\Offer;
use App\Entity\Student;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ApplicationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Application::class);
    }

    public function findByStatus(\App\Enum\ApplicationStatus $status): array
    {
        return $this->findBy(['status' => $status]);
    }

    public function findByStudent(Student $student): array
    {
        return $this->findBy(['student' => $student], ['createdAt' => 'DESC']);
    }

    public function findByOffer(Offer $offer): array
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

    public function findByCompany(Company $company, ?\App\Enum\ApplicationStatus $status = null): array
    {
        $query = $this->createQueryBuilder('a')
            ->addSelect('s', 'o')
            ->join('a.student', 's')
            ->join('a.offer', 'o')
            ->andWhere('o.company = :company')
            ->setParameter('company', $company)
            ->orderBy('a.createdAt', 'DESC');

        if ($status !== null && $status !== '') {
            $query->andWhere('a.status = :status')->setParameter('status', $status->value);
        }

        return $query->getQuery()->getResult();
    }
}
