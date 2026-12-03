<?php

namespace App\Controller;

use App\Entity\Student;
use App\Form\StudentType;
use App\Repository\RiskScoreRepository;
use App\Repository\StudentRepository;
use App\Service\SkillCatalogService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Core\User\PasswordHasherInterface;

class StudentController extends AbstractController
{
    #[Route('/mon-profil', name: 'app_student_profile', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function profile(): Response
    {
        /** @var Student $student */
        $student = $this->getUser();

        return $this->render('student/profile.html.twig', [
            'student' => $student,
        ]);
    }

    #[Route('/admin/students', name: 'app_student_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function index(StudentRepository $students, RiskScoreRepository $riskScores): Response
    {
        $studentList = $students->findBy([], ['id' => 'DESC']);
        // Build a map of student_id => latest risk score
        $riskScoreMap = [];
        foreach ($studentList as $student) {
            $score = $riskScores->findLatestByStudent($student);
            if ($score) {
                $riskScoreMap[$student->getId()] = $score;
            }
        }

        return $this->render('student/index.html.twig', [
            'students' => $studentList,
            'riskScores' => $riskScoreMap,
        ]);
    }

    #[Route('/admin/students/{id}', name: 'app_student_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function show(Student $student): Response
    {
        return $this->render('student/show.html.twig', [
            'student' => $student,
        ]);
    }

    #[Route('/admin/students/new', name: 'app_student_new', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(): Response
    {
        $form = $this->createForm(StudentType::class);

        return $this->render('student/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/admin/students/create', name: 'app_student_create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request, EntityManagerInterface $em, PasswordHasherInterface $passwordHasher, SkillCatalogService $skills): Response
    {
        $student = new Student();
        $form = $this->createForm(StudentType::class, $student);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $student->setPassword($passwordHasher->hashPassword($student, $plainPassword));
            }

            $student->setRoles(['ROLE_STUDENT']);
            $student->setIsVerified(true);

            $skills->syncStudent($student, $form->get('skillNames')->getData());
            $em->persist($student);
            $em->flush();

            $this->addFlash('success', 'Étudiant ajouté avec succès.');
            return $this->redirectToRoute('app_student_index');
        }

        return $this->render('student/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/admin/students/{id}/edit', name: 'app_student_edit', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Student $student): Response
    {
        $form = $this->createForm(StudentType::class, $student);

        return $this->render('student/edit.html.twig', [
            'form' => $form,
            'student' => $student,
        ]);
    }

    #[Route('/admin/students/{id}/update', name: 'app_student_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(Request $request, Student $student, EntityManagerInterface $em, PasswordHasherInterface $passwordHasher, SkillCatalogService $skills): Response
    {
        $form = $this->createForm(StudentType::class, $student);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $student->setPassword($passwordHasher->hashPassword($student, $plainPassword));
            }

            $skills->syncStudent($student, $form->get('skillNames')->getData());
            $em->flush();

            $this->addFlash('success', 'Étudiant modifié avec succès.');
            return $this->redirectToRoute('app_student_show', ['id' => $student->getId()]);
        }

        return $this->render('student/edit.html.twig', [
            'form' => $form,
            'student' => $student,
        ]);
    }

    #[Route('/admin/students/{id}/delete', name: 'app_student_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Student $student, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_student_index');
        }

        $em->remove($student);
        $em->flush();

        $this->addFlash('success', 'Étudiant supprimé avec succès.');
        return $this->redirectToRoute('app_student_index');
    }
}
