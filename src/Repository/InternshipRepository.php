<?php

namespace App\Repository;

use App\Entity\Internship;
use App\Entity\Student;
use App\Enum\InternshipStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InternshipRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Internship::class);
    }

    public function hasActiveForStudent(Student $student): bool
    {
        return (bool) $this->createQueryBuilder('i')
            ->select('i.id')
            ->where('i.student = :student')
            ->andWhere('i.status IN (:statuses)')
            ->setParameter('student', $student)
            ->setParameter('statuses', [InternshipStatus::ACTIVE->value, InternshipStatus::AT_RISK->value])
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findForStudentAndPeriod(Student $student, \App\Entity\AcademicPeriod $period): ?Internship
    {
        return $this->findOneBy(['student' => $student, 'academicPeriod' => $period]);
    }

    public function hasInternshipsForPeriod(\App\Entity\AcademicPeriod $period): bool
    {
        return (bool) $this->createQueryBuilder('i')
            ->select('i.id')
            ->where('i.academicPeriod = :period')
            ->setParameter('period', $period)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return list<Internship> */
    public function findAwaitingAgreementForStudent(Student $student): array
    {
        return $this->createQueryBuilder('i')
            ->leftJoin('i.convention', 'c')
            ->addSelect('c')
            ->where('i.student = :student')
            ->andWhere('i.status = :status')
            ->andWhere('c.id IS NULL')
            ->setParameter('student', $student)
            ->setParameter('status', InternshipStatus::AWAITING_AGREEMENT)
            ->orderBy('i.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
