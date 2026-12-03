<?php

namespace App\DataFixtures;

use App\Entity\AcademicSupervisor;
use App\Entity\AcademicPeriod;
use App\Entity\Application;
use App\Entity\Company;
use App\Entity\CompanySupervisor;
use App\Entity\Offer;
use App\Entity\StaffUser;
use App\Entity\Student;
use App\Entity\Track;
use App\Enum\OfferStatus;
use App\Enum\ApplicationStatus;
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
        $getOrCreate = static function (string $class, array $criteria, callable $factory) use ($om): object {
            $entity = $om->getRepository($class)->findOneBy($criteria);
            if ($entity !== null) {
                return $entity;
            }

            $entity = $factory();
            $om->persist($entity);

            return $entity;
        };

        $track = $getOrCreate(Track::class, ['code' => 'TIC'], static fn () => (new Track())
            ->setName('Ingénierie des Télécoms et Informatique')
            ->setCode('TIC'));

        $currentPeriod = $om->getRepository(AcademicPeriod::class)->findOneBy(['isCurrent' => true]);
        $period = $getOrCreate(AcademicPeriod::class, ['name' => '2026-2027'], static fn () => (new AcademicPeriod())
            ->setName('2026-2027')
            ->setStartsAt(new \DateTimeImmutable('2026-09-01'))
            ->setEndsAt(new \DateTimeImmutable('2027-08-31'))
            ->setIsCurrent($currentPeriod === null));
        if ($currentPeriod === null) {
            $period->setIsCurrent(true);
        }

        $admin = $getOrCreate(StaffUser::class, ['email' => 'admin@pfe.test'], function () {
            $user = (new StaffUser())
                ->setEmail('admin@pfe.test')
                ->setFirstName('Admin')
                ->setLastName('Plateforme')
                ->setRoles(['ROLE_ADMIN'])
                ->setIsVerified(true);
            $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));

            return $user;
        });

        $responsable = $getOrCreate(StaffUser::class, ['email' => 'responsable@pfe.test'], function () {
            $user = (new StaffUser())
                ->setEmail('responsable@pfe.test')
                ->setFirstName('Leïla')
                ->setLastName('Responsable')
                ->setRoles(['ROLE_ADMINISTRATION'])
                ->setIsVerified(true);
            $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));

            return $user;
        });

        $encadrant = $getOrCreate(AcademicSupervisor::class, ['email' => 'karim@pfe.test'], function () {
            $user = (new AcademicSupervisor())
                ->setEmail('karim@pfe.test')
                ->setFirstName('Karim')
                ->setLastName('Encadrant')
                ->setDepartment('Informatique')
                ->setRoles(['ROLE_ACADEMIC_SUPERVISOR'])
                ->setIsVerified(true);
            $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));

            return $user;
        });

        $etudiant = $getOrCreate(Student::class, ['email' => 'yasmine@pfe.test'], function () use ($track) {
            $user = (new Student())
                ->setEmail('yasmine@pfe.test')
                ->setFirstName('Yasmine')
                ->setLastName('Étudiante')
                ->setStudentNumber('E2026001')
                ->setTrack($track)
                ->setRoles(['ROLE_STUDENT'])
                ->setIsVerified(true);
            $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));

            return $user;
        });

        $company1 = $getOrCreate(Company::class, ['name' => 'Orange Maroc'], static fn () => (new Company())
            ->setName('Orange Maroc')->setSector('Télécommunications')->setCity('Casablanca')->setIsVerified(true));
        $company2 = $getOrCreate(Company::class, ['name' => 'Maroc Telecom'], static fn () => (new Company())
            ->setName('Maroc Telecom')->setSector('Télécommunications')->setCity('Rabat')->setIsVerified(true));
        $company3 = $getOrCreate(Company::class, ['name' => '6WAKE'], static fn () => (new Company())
            ->setName('6WAKE')->setSector('Développement Web')->setCity('Casablanca')->setIsVerified(true));

        $companySupervisor = $getOrCreate(CompanySupervisor::class, ['email' => 'supervisor@orange.ma'], function () use ($company1) {
            $user = (new CompanySupervisor())
                ->setEmail('supervisor@orange.ma')
                ->setFirstName('Ahmed')
                ->setLastName('Superviseur')
                ->setCompany($company1)
                ->setJobTitle('Chef de projet IT')
                ->setRoles(['ROLE_COMPANY_SUPERVISOR'])
                ->setIsVerified(true);
            $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));

            return $user;
        });

        $om->flush();

        $offer1 = $getOrCreate(Offer::class, ['title' => 'Développement d une application web de gestion', 'company' => $company1], static fn () => (new Offer())
            ->setTitle('Développement d une application web de gestion')
            ->setDescription('Développement d une plateforme web pour la gestion des ressources humaines avec Symfony et Vue.js.')
            ->setRequiredSkills('Symfony, Vue.js, MySQL, Docker')
            ->setDuration('3 mois')
            ->setLocation('Casablanca')
            ->setStatus(OfferStatus::PUBLISHED)
            ->setCompany($company1));
        $offer2 = $getOrCreate(Offer::class, ['title' => 'Intégration réseau et sécurité', 'company' => $company2], static fn () => (new Offer())
            ->setTitle('Intégration réseau et sécurité')
            ->setDescription('Mise en place d une solution de monitoring réseau et analyse des vulnérabilités avec des outils open source.')
            ->setRequiredSkills('Cisco, Wireshark, Linux, Python')
            ->setDuration('3 mois')
            ->setLocation('Rabat')
            ->setStatus(OfferStatus::PUBLISHED)
            ->setCompany($company2));
        $offer3 = $getOrCreate(Offer::class, ['title' => 'Application mobile e-commerce', 'company' => $company3], static fn () => (new Offer())
            ->setTitle('Application mobile e-commerce')
            ->setDescription('Création d une application mobile cross-platform pour une boutique en ligne avec React Native et Node.js.')
            ->setRequiredSkills('React Native, Node.js, MongoDB, Firebase')
            ->setDuration('3 mois')
            ->setLocation('Casablanca')
            ->setStatus(OfferStatus::PUBLISHED)
            ->setCompany($company3));
        $getOrCreate(Offer::class, ['title' => 'Analyse de données et intelligence artificielle', 'company' => $company1], static fn () => (new Offer())
            ->setTitle('Analyse de données et intelligence artificielle')
            ->setDescription('Analyse de données clients et mise en place d un système de recommandation basé sur le machine learning.')
            ->setRequiredSkills('Python, TensorFlow, Pandas, SQL')
            ->setDuration('3 mois')
            ->setLocation('Casablanca')
            ->setStatus(OfferStatus::CLOSED)
            ->setCompany($company1));

        $om->flush();

        $getOrCreate(\App\Entity\PfeSubject::class, ['subjectCode' => 'PFE-2026-001'], static function () use ($etudiant, $encadrant, $company1, $companySupervisor) {
            $pfe = new \App\Entity\PfeSubject();
            $pfe->setTitle('Plateforme de gestion de stages')
                ->setSubjectCode('PFE-2026-001')
                ->setDescription('Conception et réalisation d une plateforme web pour la gestion des stages des étudiants.')
                ->setStatus('In Progress')
                ->setStartDate(new \DateTime('2026-06-01'))
                ->setEndDate(new \DateTime('2026-08-31'))
                ->setStudent($etudiant)
                ->setAcademicSupervisor($encadrant)
                ->setCompany($company1)
                ->setCompanySupervisor($companySupervisor);

            return $pfe;
        });
        $getOrCreate(\App\Entity\PfeSubject::class, ['subjectCode' => 'PFE-2026-002'], static function () use ($etudiant, $encadrant) {
            $pfe = new \App\Entity\PfeSubject();
            $pfe->setTitle('Système de recommandation de films')
                ->setSubjectCode('PFE-2026-002')
                ->setDescription('Développement d un algorithme de recommandation basé sur le filtrage collaboratif.')
                ->setStatus('Proposed')
                ->setStartDate(new \DateTime('2026-09-01'))
                ->setEndDate(new \DateTime('2026-11-30'))
                ->setStudent($etudiant)
                ->setAcademicSupervisor($encadrant);

            return $pfe;
        });
        $getOrCreate(\App\Entity\PfeSubject::class, ['subjectCode' => 'PFE-2026-003'], static function () use ($etudiant, $encadrant, $company3) {
            $pfe = new \App\Entity\PfeSubject();
            $pfe->setTitle('Application IoT pour la domotique')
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

            return $pfe;
        });

        $getOrCreate(Application::class, ['student' => $etudiant, 'offer' => $offer1], static fn () => (new Application())
            ->setStudent($etudiant)
            ->setOffer($offer1)
            ->setMotivation('Je souhaite mettre en pratique mes compétences Symfony et participer à ce projet.')
            ->setStatus(ApplicationStatus::SUBMITTED));

        $om->flush();
    }
}