<?php

namespace App\Repository;

use App\Entity\Offer;
use App\Entity\Company;
use App\Enum\OfferStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class OfferRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Offer::class);
    }

    public function findByStatus(OfferStatus $status): array
    {
        return $this->findBy(['status' => $status, 'deletedAt' => null]);
    }

    public function findOpenOffers(): array
    {
        return $this->findPublished();
    }

    public function findPublished(?string $search = null): array
    {
        $query = $this->createQueryBuilder('o')
            ->leftJoin('o.company', 'c')
            ->leftJoin('o.skills', 'offerSkill')
            ->leftJoin('offerSkill.skill', 'skill')
            ->distinct()
            ->andWhere('o.status = :status')
            ->andWhere('o.deletedAt IS NULL')
            ->setParameter('status', OfferStatus::PUBLISHED->value)
            ->orderBy('o.createdAt', 'DESC');

        if ($search !== null && $search !== '') {
            $query->andWhere('o.title LIKE :search OR o.description LIKE :search OR c.name LIKE :search OR c.sector LIKE :search OR o.location LIKE :search OR o.requiredSkills LIKE :search OR skill.name LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        return $query->getQuery()->getResult();
    }

    public function findForCompany(Company $company): array
    {
        return $this->findBy(
            ['company' => $company, 'deletedAt' => null],
            ['createdAt' => 'DESC']
        );
    }

    public function countByStatus(): array
    {
        return $this->createQueryBuilder('o')
            ->select('o.status, COUNT(o.id) as count')
            ->groupBy('o.status')
            ->getQuery()
            ->getResult();
    }
}
