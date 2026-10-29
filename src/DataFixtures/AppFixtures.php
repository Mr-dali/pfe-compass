<?php

namespace App\DataFixtures;

use App\Entity\AcademicSupervisor;
use App\Entity\StaffUser;
use App\Entity\Student;
use App\Entity\Track;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $om): void
    {
        $track = (new Track())
            ->setName('Ingénierie des Télécoms et Informatique')
            ->setCode('TIC');
        $om->persist($track);

        $admin = (new StaffUser())
            ->setEmail('admin@pfe.test')
            ->setFirstName('Admin')
            ->setLastName('Plateforme')
            ->setRoles(['ROLE_ADMIN'])
            ->setIsVerified(true);

        $responsable = (new StaffUser())
            ->setEmail('responsable@pfe.test')
            ->setFirstName('Leïla')
            ->setLastName('Responsable')
            ->setRoles(['ROLE_ADMINISTRATION'])
            ->setIsVerified(true);

        $encadrant = (new AcademicSupervisor())
            ->setEmail('karim@pfe.test')
            ->setFirstName('Karim')
            ->setLastName('Encadrant')
            ->setDepartment('Informatique')
            ->setIsVerified(true);

        $etudiant = (new Student())
            ->setEmail('yasmine@pfe.test')
            ->setFirstName('Yasmine')
            ->setLastName('Étudiante')
            ->setStudentNumber('E2026001')
            ->setTrack($track)
            ->setIsVerified(true);

        foreach ([$admin, $responsable, $encadrant, $etudiant] as $user) {
            $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));
            $om->persist($user);
        }

        $om->flush();
    }
}