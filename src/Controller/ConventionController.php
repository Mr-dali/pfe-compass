<?php

namespace App\Controller;

use App\Entity\Convention;
use App\Form\ConventionType;
use App\Repository\ConventionRepository;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Workflow\WorkflowInterface;

#[Route('/conventions')]
class ConventionController extends AbstractController
{
    /**
     * Admin list all conventions
     */
    #[Route('/admin', name: 'app_convention_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function index(ConventionRepository $conventions): Response
    {
        return $this->render('convention/index.html.twig', [
            'conventions' => $conventions->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    /**
     * Admin show convention detail
     */
    #[Route('/admin/{id}', name: 'app_convention_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function show(Convention $convention): Response
    {
        return $this->render('convention/show.html.twig', [
            'convention' => $convention,
        ]);
    }

    /**
     * Admin create new convention
     */
    #[Route('/admin/new', name: 'app_convention_new', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(): Response
    {
        $convention = new Convention();
        $form = $this->createForm(ConventionType::class, $convention);

        return $this->render('convention/new.html.twig', [
            'form' => $form,
        ]);
    }

    /**
     * Admin handle create POST
     */
    #[Route('/admin/create', name: 'app_convention_create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        $convention = new Convention();
        $form = $this->createForm(ConventionType::class, $convention);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($convention);
            $em->flush();

            $this->addFlash('success', 'Convention créée avec succès.');
            return $this->redirectToRoute('app_convention_index');
        }

        return $this->render('convention/new.html.twig', [
            'form' => $form,
        ]);
    }

    /**
     * Admin edit convention
     */
    #[Route('/admin/{id}/edit', name: 'app_convention_edit', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Convention $convention): Response
    {
        // Cannot edit signed or rejected conventions
        if ($convention->isSigned() || $convention->isRejected()) {
            $this->addFlash('warning', 'Cette convention ne peut pas être modifiée dans son état actuel.');
            return $this->redirectToRoute('app_convention_show', ['id' => $convention->getId()]);
        }

        $form = $this->createForm(ConventionType::class, $convention);

        return $this->render('convention/edit.html.twig', [
            'form' => $form,
            'convention' => $convention,
        ]);
    }

    /**
     * Admin handle update POST
     */
    #[Route('/admin/{id}/update', name: 'app_convention_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(Request $request, Convention $convention, EntityManagerInterface $em): Response
    {
        if ($convention->isSigned() || $convention->isRejected()) {
            $this->addFlash('warning', 'Cette convention ne peut pas être modifiée dans son état actuel.');
            return $this->redirectToRoute('app_convention_show', ['id' => $convention->getId()]);
        }

        $form = $this->createForm(ConventionType::class, $convention);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $convention->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Convention modifiée avec succès.');
            return $this->redirectToRoute('app_convention_show', ['id' => $convention->getId()]);
        }

        return $this->render('convention/edit.html.twig', [
            'form' => $form,
            'convention' => $convention,
        ]);
    }

    /**
     * Admin delete convention
     */
    #[Route('/admin/{id}/delete', name: 'app_convention_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Convention $convention, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_index');
        }

        $em->remove($convention);
        $em->flush();

        $this->addFlash('success', 'Convention supprimée avec succès.');
        return $this->redirectToRoute('app_convention_index');
    }

    /**
     * Company supervisor validates convention
     */
    #[Route('/{id}/company-validate', name: 'app_convention_company_validate', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function companyValidate(Request $request, Convention $convention, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager, WorkflowInterface $convention_workflow, NotificationService $notifService): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('validate', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_my_company');
        }

        $comments = trim($request->request->get('comments', ''));
        $convention->setCompanyComments($comments ?: null);

        $convention_workflow->apply($convention, 'company_validate');
        $convention->setCompanyValidatedAt(new \DateTimeImmutable());
        $convention->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $student = $convention->getStudent();
        if ($student) {
            $notifService->conventionUpdated($student, $convention->getTitle(), 'Validée par l\'entreprise', $convention->getId());
        }

        $this->addFlash('success', 'Convention validée par l\'entreprise.');
        return $this->redirectToRoute('app_convention_my_company');
    }

    /**
     * Company supervisor rejects convention
     */
    #[Route('/{id}/company-reject', name: 'app_convention_company_reject', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function companyReject(Request $request, Convention $convention, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager, WorkflowInterface $convention_workflow, NotificationService $notifService): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('reject', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_my_company');
        }

        $comments = trim($request->request->get('comments', ''));
        $convention->setCompanyComments($comments ?: null);

        $convention_workflow->apply($convention, 'company_reject');
        $convention->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $student = $convention->getStudent();
        if ($student) {
            $notifService->conventionUpdated($student, $convention->getTitle(), 'Rejetée par l\'entreprise', $convention->getId());
        }

        $this->addFlash('warning', 'Convention rejetée par l\'entreprise.');
        return $this->redirectToRoute('app_convention_my_company');
    }

    /**
     * Academic supervisor validates convention
     */
    #[Route('/{id}/academic-validate', name: 'app_convention_academic_validate', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ACADEMIC_SUPERVISOR')]
    public function academicValidate(Request $request, Convention $convention, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager, WorkflowInterface $convention_workflow, NotificationService $notifService): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('validate', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_my_academic');
        }

        $comments = trim($request->request->get('comments', ''));
        $convention->setAcademicComments($comments ?: null);

        $convention_workflow->apply($convention, 'academic_validate');
        $convention->setAcademicValidatedAt(new \DateTimeImmutable());
        $convention->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $student = $convention->getStudent();
        if ($student) {
            $notifService->conventionUpdated($student, $convention->getTitle(), 'Validée par l\'encadrant académique', $convention->getId());
        }

        $this->addFlash('success', 'Convention validée par l\'encadrant académique.');
        return $this->redirectToRoute('app_convention_my_academic');
    }

    /**
     * Academic supervisor rejects convention
     */
    #[Route('/{id}/academic-reject', name: 'app_convention_academic_reject', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ACADEMIC_SUPERVISOR')]
    public function academicReject(Request $request, Convention $convention, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager, WorkflowInterface $convention_workflow, NotificationService $notifService): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('reject', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_my_academic');
        }

        $comments = trim($request->request->get('comments', ''));
        $convention->setAcademicComments($comments ?: null);

        $convention_workflow->apply($convention, 'academic_reject');
        $convention->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $student = $convention->getStudent();
        if ($student) {
            $notifService->conventionUpdated($student, $convention->getTitle(), 'Rejetée par l\'encadrant académique', $convention->getId());
        }

        $this->addFlash('warning', 'Convention rejetée par l\'encadrant académique.');
        return $this->redirectToRoute('app_convention_my_academic');
    }

    /**
     * Admin validates convention (final validation before signing)
     */
    #[Route('/{id}/admin-validate', name: 'app_convention_admin_validate', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminValidate(Request $request, Convention $convention, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager, WorkflowInterface $convention_workflow, NotificationService $notifService): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('validate', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_show', ['id' => $convention->getId()]);
        }

        $comments = trim($request->request->get('comments', ''));
        $convention->setAdminComments($comments ?: null);

        $convention_workflow->apply($convention, 'admin_validate');
        $convention->setAdminValidatedAt(new \DateTimeImmutable());
        $convention->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $student = $convention->getStudent();
        if ($student) {
            $notifService->conventionUpdated($student, $convention->getTitle(), 'Validée par l\'administration', $convention->getId());
        }

        $this->addFlash('success', 'Convention validée par l\'administration.');
        return $this->redirectToRoute('app_convention_show', ['id' => $convention->getId()]);
    }

    /**
     * Admin signs convention (final step)
     */
    #[Route('/{id}/sign', name: 'app_convention_sign', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function sign(Convention $convention, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager, WorkflowInterface $convention_workflow, Request $request, NotificationService $notifService): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('sign', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_show', ['id' => $convention->getId()]);
        }

        $convention_workflow->apply($convention, 'sign');
        $convention->setSignedAt(new \DateTimeImmutable());
        $convention->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $student = $convention->getStudent();
        if ($student) {
            $notifService->conventionUpdated($student, $convention->getTitle(), 'Signée', $convention->getId());
        }

        $this->addFlash('success', 'Convention signée avec succès !');
        return $this->redirectToRoute('app_convention_show', ['id' => $convention->getId()]);
    }

    /**
     * Company supervisor view — conventions for their company
     */
    #[Route('/my-company', name: 'app_convention_my_company', methods: ['GET'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function myCompany(ConventionRepository $conventions): Response
    {
        $companySupervisor = $this->getUser();
        $company = $companySupervisor->getCompany();

        if (!$company) {
            $this->addFlash('warning', 'Vous n\'êtes pas associé à une entreprise.');
            return $this->redirectToRoute('app_home');
        }

        return $this->render('convention/my_company.html.twig', [
            'conventions' => $conventions->findByCompany($company),
        ]);
    }

    /**
     * Academic supervisor view — conventions for their students
     */
    #[Route('/my-academic', name: 'app_convention_my_academic', methods: ['GET'])]
    #[IsGranted('ROLE_ACADEMIC_SUPERVISOR')]
    public function myAcademic(ConventionRepository $conventions): Response
    {
        $academicSupervisor = $this->getUser();

        return $this->render('convention/my_academic.html.twig', [
            'conventions' => $conventions->findBy(['academicSupervisor' => $academicSupervisor], ['createdAt' => 'DESC']),
        ]);
    }

    /**
     * Student view — their own conventions
     */
    #[Route('/my-conventions', name: 'app_convention_my_student', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function myStudent(ConventionRepository $conventions): Response
    {
        $student = $this->getUser();

        return $this->render('convention/my_student.html.twig', [
            'conventions' => $conventions->findByStudent($student),
        ]);
    }
}
