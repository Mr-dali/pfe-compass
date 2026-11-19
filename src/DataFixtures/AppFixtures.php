<?php

namespace App\DataFixtures;

use App\Entity\AcademicSupervisor;
use App\Entity\Company;
use App\Entity\CompanySupervisor;
use App\Entity\Offer;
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
            ->setRoles(['ROLE_ACADEMIC_SUPERVISOR'])
            ->setIsVerified(true);

        $etudiant = (new Student())
            ->setEmail('yasmine@pfe.test')
            ->setFirstName('Yasmine')
            ->setLastName('Étudiante')
            ->setStudentNumber('E2026001')
            ->setTrack($track)
            ->setRoles(['ROLE_STUDENT'])
            ->setIsVerified(true);

        foreach ([$admin, $responsable, $encadrant, $etudiant] as $user) {
            $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));
            $om->persist($user);
        }

        // Companies
        $company1 = (new Company())
            ->setName('Orange Maroc')
            ->setSector('Télécommunications')
            ->setCity('Casablanca')
            ->setIsVerified(true);
        $om->persist($company1);

        $company2 = (new Company())
            ->setName('Maroc Telecom')
            ->setSector('Télécommunications')
            ->setCity('Rabat')
            ->setIsVerified(true);
        $om->persist($company2);

        $company3 = (new Company())
            ->setName('6WAKE')
            ->setSector('Développement Web')
            ->setCity('Casablanca')
            ->setIsVerified(true);
        $om->persist($company3);

        // Company Supervisor
        $companySupervisor = (new CompanySupervisor())
            ->setEmail('supervisor@orange.ma')
            ->setFirstName('Ahmed')
            ->setLastName('Superviseur')
            ->setCompany($company1)
            ->setJobTitle('Chef de projet IT')
            ->setRoles(['ROLE_COMPANY_SUPERVISOR'])
            ->setIsVerified(true);
        $companySupervisor->setPassword($this->hasher->hashPassword($companySupervisor, 'Password123!'));
        $om->persist($companySupervisor);

        $om->flush();

        // Offers
        $offer1 = (new Offer())
            ->setTitle('Développement d une application web de gestion')
            ->setDescription('Développement d une plateforme web pour la gestion des ressources humaines avec Symfony et Vue.js.')
            ->setRequiredSkills('Symfony, Vue.js, MySQL, Docker')
            ->setDuration(3)
            ->setLocation('Casablanca')
            ->setStatus('Open')
            ->setCompany($company1);
        $om->persist($offer1);

        $offer2 = (new Offer())
            ->setTitle('Intégration réseau et sécurité')
            ->setDescription('Mise en place d une solution de monitoring réseau et analyse des vulnérabilités avec des outils open source.')
            ->setRequiredSkills('Cisco, Wireshark, Linux, Python')
            ->setDuration(3)
            ->setLocation('Rabat')
            ->setStatus('Open')
            ->setCompany($company2);
        $om->persist($offer2);

        $offer3 = (new Offer())
            ->setTitle('Application mobile e-commerce')
            ->setDescription('Création d une application mobile cross-platform pour une boutique en ligne avec React Native et Node.js.')
            ->setRequiredSkills('React Native, Node.js, MongoDB, Firebase')
            ->setDuration(3)
            ->setLocation('Casablanca')
            ->setStatus('Open')
            ->setCompany($company3);
        $om->persist($offer3);

        $offer4 = (new Offer())
            ->setTitle('Analyse de données et intelligence artificielle')
            ->setDescription('Analyse de données clients et mise en place d un système de recommandation basé sur le machine learning.')
            ->setRequiredSkills('Python, TensorFlow, Pandas, SQL')
            ->setDuration(3)
            ->setLocation('Casablanca')
            ->setStatus('Closed')
            ->setCompany($company1);
        $om->persist($offer4);

        $om->flush();

        // PFE Subjects
        $pfe1 = new \App\Entity\PfeSubject();
        $pfe1->setTitle('Plateforme de gestion de stages')
            ->setSubjectCode('PFE-2026-001')
            ->setDescription('Conception et réalisation d une plateforme web pour la gestion des stages des étudiants.')
            ->setStatus('In Progress')
            ->setStartDate(new \DateTime('2026-06-01'))
            ->setEndDate(new \DateTime('2026-08-31'))
            ->setStudent($etudiant)
            ->setAcademicSupervisor($encadrant)
            ->setCompany($company1)
            ->setCompanySupervisor($companySupervisor);
        $om->persist($pfe1);

        $pfe2 = new \App\Entity\PfeSubject();
        $pfe2->setTitle('Système de recommandation de films')
            ->setSubjectCode('PFE-2026-002')
            ->setDescription('Développement d un algorithme de recommandation basé sur le filtrage collaboratif.')
            ->setStatus('Proposed')
            ->setStartDate(new \DateTime('2026-09-01'))
            ->setEndDate(new \DateTime('2026-11-30'))
            ->setStudent($etudiant)
            ->setAcademicSupervisor($encadrant);
        $om->persist($pfe2);

        $pfe3 = new \App\Entity\PfeSubject();
        $pfe3->setTitle('Application IoT pour la domotique')
            ->setSubjectCode('PFE-2026-003')
            ->setDescription('Création d une application de contrôle domotique avec des capteurs IoT et une interface web.')
            ->setStatus('Completed')
            ->setStartDate(new \DateTime('2026-03-01'))
            ->setEndDate(new \DateTime('2026-05-31'))
            ->setDefenseDate(new \DateTime('2026-06-15'))
            ->setStudent($etudiant)
            ->setGrade(17)
            ->setEvaluation('Très bon travail, excellente présentation.')
            ->setAcademicSupervisor($encadrant)
            ->setCompany($company3);
        $om->persist($pfe3);

        $om->flush();
    }
}