<?php

namespace App\Controller;

use App\Entity\AcademicSupervisor;
use App\Entity\CompanySupervisor;
use App\Entity\Student;
use App\Entity\User;
use App\Enum\ApplicationStatus;
use App\Enum\DeliverableStatus;
use App\Enum\DefenseStatus;
use App\Enum\MilestoneStatus;
use App\Repository\AcademicSupervisorRepository;
use App\Repository\ApplicationRepository;
use App\Repository\CompanyRepository;
use App\Repository\CompanySupervisorRepository;
use App\Repository\ConventionRepository;
use App\Repository\DefenseEntityRepository;
use App\Repository\MilestoneRepository;
use App\Repository\OfferRepository;
use App\Repository\PfeSubjectRepository;
use App\Repository\RiskScoreRepository;
use App\Repository\StudentRepository;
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
        UserRepository $users,
        ApplicationRepository $applications,
        OfferRepository $offers,
        DefenseEntityRepository $defenses,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $roles = $user->getRoles();
        $isStudent = in_array('ROLE_STUDENT', $roles, true);
        $isAcademic = in_array('ROLE_ACADEMIC_SUPERVISOR', $roles, true);
        $isCompanySupervisor = in_array('ROLE_COMPANY_SUPERVISOR', $roles, true);
        $isAdmin = in_array('ROLE_ADMIN', $roles, true);
        $isAdministration = in_array('ROLE_ADMINISTRATION', $roles, true);
        $isStaffDashboard = $isAdmin || $isAdministration;

        $stats = [];
        if ($isStaffDashboard) {
            $stats = [
                'students' => $students->count([]),
                'academics' => $academics->count([]),
                'companies' => $companies->count([]),
                'companySupervisors' => $companySupervisors->count([]),
                'pfeSubjects' => $pfeSubjects->count([]),
                'pfeInProgress' => $pfeSubjects->countByStatus('In Progress'),
                'pfeCompleted' => $pfeSubjects->countByStatus('Completed'),
                'conventions' => $conventions->count([]),
                'conventionsPending' => array_sum(array_map(
                    static fn (string $place): int => $conventions->count(['workflowPlace' => $place]),
                    ['submitted', 'company_approved', 'academic_approved'],
                )),
                'milestones' => $milestones->count([]),
                'milestonesCompleted' => $milestones->count(['status' => MilestoneStatus::VALIDATED]),
                'milestonesOverdue' => count($milestones->findOverdue()),
                'tracks' => $tracks->count([]),
                'users' => $users->count([]),
                'activeUsers' => $users->count(['isActive' => true]),
                'riskScores' => $riskScores->count([]),
                'riskAtRisk' => $riskScores->countAtRisk(50),
                'riskAverage' => round($riskScores->getAverageScore(), 1),
            ];
        }

        $myPfeSubjects = [];
        $myStudents = [];
        $myCompanyPfes = [];
        $roleStats = [];
        $latestRiskScore = null;

        if ($user instanceof Student && $isStudent) {
            $myPfeSubjects = $pfeSubjects->findBy(['student' => $user]);
            $myApplications = $applications->findByStudent($user);
            $myConventions = $conventions->findByStudent($user);
            $myMilestones = [];
            foreach ($myPfeSubjects as $subject) {
                foreach ($subject->getMilestones() as $milestone) {
                    $myMilestones[] = $milestone;
                }
            }

            $upcomingDefenses = array_filter(
                $defenses->findVisibleTo($user),
                static fn ($defense): bool => in_array(
                    $defense->getStatus(),
                    [DefenseStatus::PUBLISHED, DefenseStatus::RESCHEDULED],
                    true,
                ) && $defense->getDefenseDate() !== null
                    && $defense->getDefenseDate() >= new \DateTimeImmutable(),
            );
            $latestRiskScore = $riskScores->findLatestByStudent($user);
            $roleStats = [
                'pfeSubjects' => count($myPfeSubjects),
                'applicationsPending' => count(array_filter(
                    $myApplications,
                    static fn ($application): bool => $application->getStatus() === ApplicationStatus::SUBMITTED,
                )),
                'milestonesPending' => count(array_filter(
                    $myMilestones,
                    static fn ($milestone): bool => $milestone->getStatus() !== MilestoneStatus::VALIDATED,
                )),
                'conventionsPending' => count(array_filter(
                    $myConventions,
                    static fn ($convention): bool => !in_array($convention->getWorkflowPlace(), ['validated', 'cancelled'], true),
                )),
                'upcomingDefenses' => count($upcomingDefenses),
            ];
        }

        if ($user instanceof AcademicSupervisor && $isAcademic) {
            $myPfeSubjects = $pfeSubjects->findBy(['academicSupervisor' => $user]);
            $studentIds = array_values(array_unique(array_filter(array_map(
                static fn ($pfe): ?int => $pfe->getStudent()?->getId(),
                $myPfeSubjects,
            ))));
            if ($studentIds !== []) {
                $myStudents = $students->findBy(['id' => $studentIds]);
            }

            $pendingDeliverables = 0;
            foreach ($myPfeSubjects as $subject) {
                foreach ($subject->getMilestones() as $milestone) {
                    foreach ($milestone->getDeliverables() as $deliverable) {
                        if ($deliverable->getStatus() === DeliverableStatus::SUBMITTED) {
                            $pendingDeliverables++;
                        }
                    }
                }
            }
            $academicConventions = $conventions->findBy([
                'academicSupervisor' => $user,
                'workflowPlace' => 'company_approved',
            ]);
            $academicRiskScores = $riskScores->findByAcademicSupervisor($user);
            $atRiskStudentIds = [];
            foreach ($academicRiskScores as $score) {
                if ($score->getScore() >= 50 && $score->getStudent()?->getId() !== null) {
                    $atRiskStudentIds[$score->getStudent()->getId()] = true;
                }
            }
            $roleStats = [
                'pfeSubjects' => count($myPfeSubjects),
                'students' => count($myStudents),
                'deliverablesPending' => $pendingDeliverables,
                'conventionsPending' => count($academicConventions),
                'studentsAtRisk' => count($atRiskStudentIds),
            ];
        }

        if ($user instanceof CompanySupervisor && $isCompanySupervisor) {
            $myCompanyPfes = $pfeSubjects->findBy(['companySupervisor' => $user]);
            $company = $user->getCompany();
            $companyOffers = $company === null ? [] : $offers->findForCompany($company);
            $companyApplications = $company === null
                ? []
                : $applications->findByCompany($company, ApplicationStatus::SUBMITTED);
            $companyConventions = $company === null ? [] : $conventions->findByCompany($company);
            $roleStats = [
                'projects' => count($myCompanyPfes),
                'offers' => count($companyOffers),
                'applicationsPending' => count($companyApplications),
                'conventionsPending' => count(array_filter(
                    $companyConventions,
                    static fn ($convention): bool => $convention->getWorkflowPlace() === 'submitted',
                )),
            ];
        }

        if ($isAdministration) {
            $roleStats['conventionsPending'] = $conventions->count(['workflowPlace' => 'academic_approved']);
        }

        return $this->render('home/index.html.twig', [
            'stats' => $stats,
            'roleStats' => $roleStats,
            'latestRiskScore' => $latestRiskScore,
            'isStudent' => $isStudent,
            'isAcademic' => $isAcademic,
            'isCompanySupervisor' => $isCompanySupervisor,
            'isAdmin' => $isAdmin,
            'isAdministration' => $isAdministration,
            'isStaffDashboard' => $isStaffDashboard,
            'myPfeSubjects' => $myPfeSubjects,
            'myStudents' => $myStudents,
            'myCompanyPfes' => $myCompanyPfes,
        ]);
    }
}
