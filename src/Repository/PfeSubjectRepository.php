<?php

namespace App\Repository;

use App\Entity\AcademicSupervisor;
use App\Entity\PfeSubject;
use App\Entity\Student;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PfeSubject>
 */
class PfeSubjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PfeSubject::class);
    }

    public function findByStatus(string $status): array
    {
        return $this->findBy(['status' => $status]);
    }

    public function countByStatus(string $status): int
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.status = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findAssignedAcademicSupervisor(Student $student): ?AcademicSupervisor
    {
        $subject = $this->createQueryBuilder('p')
            ->where('p.student = :student')
            ->andWhere('p.academicSupervisor IS NOT NULL')
            ->andWhere('p.status IN (:statuses)')
            ->setParameter('student', $student)
            ->setParameter('statuses', ['Proposed', 'Approved', 'In Progress', 'Under Review'])
            ->orderBy('p.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $subject?->getAcademicSupervisor();
    }

    public function findActiveForStudent(Student $student): ?PfeSubject
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.student = :student')
            ->andWhere('p.status IN (:statuses)')
            ->setParameter('student', $student)
            ->setParameter('statuses', ['Approved', 'In Progress'])
            ->orderBy('p.updatedAt', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
