<?php

namespace App\Controller;

use App\Entity\AcademicSupervisor;
use App\Entity\CompanySupervisor;
use App\Entity\Student;
use App\Enum\MilestoneStatus;
use App\Repository\StudentRepository;
use App\Repository\AcademicSupervisorRepository;
use App\Repository\CompanyRepository;
use App\Repository\CompanySupervisorRepository;
use App\Repository\ConventionRepository;
use App\Repository\MilestoneRepository;
use App\Repository\PfeSubjectRepository;
use App\Repository\RiskScoreRepository;
use App\Repository\TrackRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/home', name: 'app_home')]
    public function index(
        StudentRepository $students,
        AcademicSupervisorRepository $academics,
        CompanyRepository $companies,
        CompanySupervisorRepository $companySupervisors,
        PfeSubjectRepository $pfeSubjects,
        ConventionRepository $conventions,
        MilestoneRepository $milestones,
        RiskScoreRepository $riskScores,
        TrackRepository $tracks,
        UserRepository $users
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getUser();
        $role = $user->getRoles();

        $isStudent = in_array('ROLE_STUDENT', $role);
        $isAcademic = in_array('ROLE_ACADEMIC_SUPERVISOR', $role);
        $isCompanySupervisor = in_array('ROLE_COMPANY_SUPERVISOR', $role);
        $isAdmin = in_array('ROLE_ADMIN', $role);

        // Role-specific data
        $myPfeSubjects = [];
        $myStudents = [];
        $myCompanyPfes = [];

        if ($isStudent) {
            $myPfeSubjects = $pfeSubjects->findBy(['student' => $user]);
        }

        if ($isAcademic) {
            $myPfeSubjects = $pfeSubjects->findBy(['academicSupervisor' => $user]);
            // Get distinct students assigned to this academic
            $studentIds = array_map(function ($pfe) {
                return $pfe->getStudent() ? $pfe->getStudent()->getId() : null;
            }, $myPfeSubjects);
            $studentIds = array_filter(array_unique($studentIds));
            if ($studentIds) {
                $myStudents = $students->findBy(['id' => $studentIds]);
            }
        }

        if ($isCompanySupervisor) {
            $myCompanyPfes = $pfeSubjects->findBy(['companySupervisor' => $user]);
        }

        return $this->render('home/index.html.twig', [
            'stats' => [
                'students' => $students->count([]),
                'academics' => $academics->count([]),
                'companies' => $companies->count([]),
                'companySupervisors' => $companySupervisors->count([]),
                'pfeSubjects' => $pfeSubjects->count([]),
                'pfeInProgress' => $pfeSubjects->countByStatus('In Progress'),
                'pfeCompleted' => $pfeSubjects->countByStatus('Completed'),
                'conventions' => $conventions->count([]),
                'conventionsSigned' => $conventions->count(['workflowPlace' => 'validated']),
                'conventionsPending' => $conventions->count(['workflowPlace' => 'draft']),
                'milestones' => $milestones->count([]),
                'milestonesCompleted' => $milestones->count(['status' => MilestoneStatus::VALIDATED]),
                'milestonesOverdue' => count($milestones->findOverdue()),
                'tracks' => $tracks->count([]),
                'users' => $users->count([]),
                'riskScores' => $riskScores->count([]),
                'riskAtRisk' => $riskScores->countAtRisk(50),
                'riskAverage' => round($riskScores->getAverageScore(), 1),
            ],
            'isStudent' => $isStudent,
            'isAcademic' => $isAcademic,
            'isCompanySupervisor' => $isCompanySupervisor,
            'isAdmin' => $isAdmin,
            'myPfeSubjects' => $myPfeSubjects,
            'myStudents' => $myStudents,
            'myCompanyPfes' => $myCompanyPfes,
        ]);
    }
}