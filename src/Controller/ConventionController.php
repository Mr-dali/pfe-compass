<?php

namespace App\Controller;

use App\Entity\Convention;
use App\Entity\AcademicSupervisor;
use App\Entity\CompanySupervisor;
use App\Entity\Internship;
use App\Entity\Student;
use App\Entity\User;
use App\Form\AgreementDraftType;
use App\Form\ConventionType;
use App\Repository\ConventionRepository;
use App\Repository\InternshipRepository;
use App\Repository\PfeSubjectRepository;
use App\Security\ConventionVoter;
use App\Service\AgreementWorkflow;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Http\Attribute\IsGranted;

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
        if (!$this->isLegacyDraft($convention)) {
            $this->addFlash('warning', 'Seul un brouillon non associé à un stage peut être modifié ici.');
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
        if (!$this->isLegacyDraft($convention)) {
            $this->addFlash('warning', 'Seul un brouillon non associé à un stage peut être modifié ici.');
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
        if (!$this->isLegacyDraft($convention)) {
            $this->addFlash('error', 'Une convention liée à un stage ou à un historique ne peut pas être supprimée.');
            return $this->redirectToRoute('app_convention_show', ['id' => $convention->getId()]);
        }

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
    public function companyValidate(Request $request, Convention $convention, CsrfTokenManager $csrfTokenManager, AgreementWorkflow $agreementWorkflow, NotificationService $notifService): Response
    {
        $this->denyAccessUnlessGranted(ConventionVoter::COMPANY_APPROVE, $convention);
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('validate', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_my_company');
        }

        $comments = trim((string) $request->request->get('comments', ''));
        try {
            $agreementWorkflow->apply($convention, $this->currentUser(), 'company_approve', $comments ?: null);
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
            return $this->redirectToRoute('app_convention_my_company');
        }

        $student = $convention->getStudent();
        if ($student) {
            $notifService->conventionUpdated($student, $convention->getTitle(), 'Validée par l\'entreprise', $convention->getId());
        }

        $this->addFlash('success', 'Convention validée par l\'entreprise.');
        return $this->redirectToRoute('app_convention_my_company');
    }

    /**
     * Company supervisor requests a correction
     */
    #[Route('/{id}/company-reject', name: 'app_convention_company_reject', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function companyReject(Request $request, Convention $convention, CsrfTokenManager $csrfTokenManager, AgreementWorkflow $agreementWorkflow, NotificationService $notifService): Response
    {
        $this->denyAccessUnlessGranted(ConventionVoter::REQUEST_CORRECTION, $convention);
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('reject', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_my_company');
        }

        $comments = trim((string) $request->request->get('comments', ''));
        try {
            $agreementWorkflow->apply($convention, $this->currentUser(), 'request_correction', $comments);
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
            return $this->redirectToRoute('app_convention_my_company');
        }

        $student = $convention->getStudent();
        if ($student) {
            $notifService->conventionUpdated($student, $convention->getTitle(), 'Correction demandée par l\'entreprise', $convention->getId());
        }

        $this->addFlash('warning', 'Une correction a été demandée par l\'entreprise.');
        return $this->redirectToRoute('app_convention_my_company');
    }

    /**
     * Academic supervisor validates convention
     */
    #[Route('/{id}/academic-validate', name: 'app_convention_academic_validate', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ACADEMIC_SUPERVISOR')]
    public function academicValidate(Request $request, Convention $convention, CsrfTokenManager $csrfTokenManager, AgreementWorkflow $agreementWorkflow, NotificationService $notifService): Response
    {
        $this->denyAccessUnlessGranted(ConventionVoter::ACADEMIC_APPROVE, $convention);
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('validate', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_my_academic');
        }

        $comments = trim((string) $request->request->get('comments', ''));
        try {
            $agreementWorkflow->apply($convention, $this->currentUser(), 'academic_approve', $comments ?: null);
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
            return $this->redirectToRoute('app_convention_my_academic');
        }

        $student = $convention->getStudent();
        if ($student) {
            $notifService->conventionUpdated($student, $convention->getTitle(), 'Validée par l\'encadrant académique', $convention->getId());
        }

        $this->addFlash('success', 'Convention validée par l\'encadrant académique.');
        return $this->redirectToRoute('app_convention_my_academic');
    }

    /**
     * Academic supervisor requests a correction
     */
    #[Route('/{id}/academic-reject', name: 'app_convention_academic_reject', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ACADEMIC_SUPERVISOR')]
    public function academicReject(Request $request, Convention $convention, CsrfTokenManager $csrfTokenManager, AgreementWorkflow $agreementWorkflow, NotificationService $notifService): Response
    {
        $this->denyAccessUnlessGranted(ConventionVoter::REQUEST_CORRECTION, $convention);
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('reject', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_my_academic');
        }

        $comments = trim((string) $request->request->get('comments', ''));
        try {
            $agreementWorkflow->apply($convention, $this->currentUser(), 'request_correction', $comments);
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
            return $this->redirectToRoute('app_convention_my_academic');
        }

        $student = $convention->getStudent();
        if ($student) {
            $notifService->conventionUpdated($student, $convention->getTitle(), 'Correction demandée par l\'encadrant académique', $convention->getId());
        }

        $this->addFlash('warning', 'Une correction a été demandée par l\'encadrant académique.');
        return $this->redirectToRoute('app_convention_my_academic');
    }

    /**
     * Administration performs the final validation
     */
    #[Route('/{id}/admin-validate', name: 'app_convention_admin_validate', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMINISTRATION')]
    public function adminValidate(Request $request, Convention $convention, CsrfTokenManager $csrfTokenManager, AgreementWorkflow $agreementWorkflow, NotificationService $notifService): Response
    {
        $this->denyAccessUnlessGranted(ConventionVoter::ADMIN_APPROVE, $convention);
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('validate', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_convention_my_administration');
        }

        $comments = trim((string) $request->request->get('comments', ''));
        try {
            $agreementWorkflow->apply($convention, $this->currentUser(), 'admin_approve', $comments ?: null);
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
            return $this->redirectToRoute('app_convention_my_administration');
        }

        $student = $convention->getStudent();
        if ($student) {
            $notifService->conventionUpdated($student, $convention->getTitle(), 'Validée', $convention->getId());
        }

        $this->addFlash('success', 'Convention validée par l’administration.');
        return $this->redirectToRoute('app_convention_my_administration');
    }

    /**
     * Company supervisor view — conventions for their company
     */
    #[Route('/my-company', name: 'app_convention_my_company', methods: ['GET'])]
    #[IsGranted('ROLE_COMPANY_SUPERVISOR')]
    public function myCompany(ConventionRepository $conventions): Response
    {
        $companySupervisor = $this->currentCompanySupervisor();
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
        $academicSupervisor = $this->currentAcademicSupervisor();

        return $this->render('convention/my_academic.html.twig', [
            'conventions' => $conventions->findBy(['academicSupervisor' => $academicSupervisor], ['createdAt' => 'DESC']),
        ]);
    }

    /**
     * Student view — their own conventions
     */
    #[Route('/my-conventions', name: 'app_convention_my_student', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function myStudent(ConventionRepository $conventions, InternshipRepository $internships): Response
    {
        $student = $this->currentStudent();

        return $this->render('convention/my_student.html.twig', [
            'conventions' => $conventions->findByStudent($student),
            'internships' => $internships->findAwaitingAgreementForStudent($student),
        ]);
    }

    #[Route('/internships/{id}/new', name: 'app_convention_student_new', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_STUDENT')]
    public function studentNew(
        Request $request,
        Internship $internship,
        PfeSubjectRepository $subjects,
        EntityManagerInterface $em,
    ): Response {
        $this->denyAccessUnlessGranted(ConventionVoter::CREATE, $internship);
        $student = $this->currentStudent();
        $academicSupervisor = $subjects->findAssignedAcademicSupervisor($student);
        $company = $internship->getOffer()?->getCompany();

        if ($academicSupervisor === null || $company === null) {
            $this->addFlash('warning', 'Un encadrant académique ou une entreprise doit être associé au stage avant de créer la convention.');
            return $this->redirectToRoute('app_convention_my_student');
        }

        $convention = (new Convention())
            ->setTitle('Convention de stage - '.$internship->getOffer()->getTitle())
            ->setStudent($student)
            ->setCompany($company)
            ->setAcademicSupervisor($academicSupervisor)
            ->setInternship($internship);
        $form = $this->createForm(AgreementDraftType::class, $convention);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($convention);
            $em->flush();
            $this->addFlash('success', 'Brouillon de convention créé.');

            return $this->redirectToRoute('app_convention_my_show', ['id' => $convention->getId()]);
        }

        return $this->render('convention/student_form.html.twig', [
            'form' => $form,
            'convention' => $convention,
            'internship' => $internship,
        ]);
    }

    #[Route('/my-conventions/{id}/edit', name: 'app_convention_student_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_STUDENT')]
    public function studentEdit(Request $request, Convention $convention, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(ConventionVoter::EDIT, $convention);
        $form = $this->createForm(AgreementDraftType::class, $convention);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $convention->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();
            $this->addFlash('success', 'Brouillon de convention enregistré.');

            return $this->redirectToRoute('app_convention_my_show', ['id' => $convention->getId()]);
        }

        return $this->render('convention/student_form.html.twig', [
            'form' => $form,
            'convention' => $convention,
            'internship' => $convention->getInternship(),
        ]);
    }

    #[Route('/my-conventions/{id}/submit', name: 'app_convention_student_submit', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_STUDENT')]
    public function studentSubmit(
        Request $request,
        Convention $convention,
        CsrfTokenManager $csrfTokenManager,
        AgreementWorkflow $agreementWorkflow,
    ): Response {
        $this->denyAccessUnlessGranted(ConventionVoter::SUBMIT, $convention);
        if (!$csrfTokenManager->isTokenValid('submit-convention-'.$convention->getId(), $request->request->get('token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');

            return $this->redirectToRoute('app_convention_my_show', ['id' => $convention->getId()]);
        }

        try {
            $agreementWorkflow->apply($convention, $this->currentUser(), 'submit');
            $this->addFlash('success', 'Convention soumise pour validation.');
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_convention_my_show', ['id' => $convention->getId()]);
    }

    #[Route('/my-conventions/{id}/cancel', name: 'app_convention_student_cancel', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_STUDENT')]
    public function studentCancel(
        Request $request,
        Convention $convention,
        CsrfTokenManager $csrfTokenManager,
        AgreementWorkflow $agreementWorkflow,
    ): Response {
        $this->denyAccessUnlessGranted(ConventionVoter::CANCEL, $convention);
        if (!$csrfTokenManager->isTokenValid('cancel-convention-'.$convention->getId(), $request->request->get('token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');

            return $this->redirectToRoute('app_convention_my_show', ['id' => $convention->getId()]);
        }

        try {
            $agreementWorkflow->apply($convention, $this->currentUser(), 'cancel');
            $this->addFlash('success', 'Convention annulée.');
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_convention_my_student');
    }

    #[Route('/my/{id}', name: 'app_convention_my_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function myShow(Convention $convention): Response
    {
        $this->denyAccessUnlessGranted(ConventionVoter::VIEW, $convention);

        return $this->render('convention/my_show.html.twig', [
            'convention' => $convention,
        ]);
    }

    #[Route('/administration', name: 'app_convention_my_administration', methods: ['GET'])]
    #[IsGranted('ROLE_ADMINISTRATION')]
    public function myAdministration(ConventionRepository $conventions): Response
    {
        return $this->render('convention/my_administration.html.twig', [
            'conventions' => $conventions->findByWorkflowPlace('academic_approved'),
        ]);
    }

    #[Route('/{id}/admin-correction', name: 'app_convention_admin_correction', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMINISTRATION')]
    public function adminCorrection(
        Request $request,
        Convention $convention,
        CsrfTokenManager $csrfTokenManager,
        AgreementWorkflow $agreementWorkflow,
        NotificationService $notifService,
    ): Response {
        $this->denyAccessUnlessGranted(ConventionVoter::REQUEST_CORRECTION, $convention);
        if (!$csrfTokenManager->isTokenValid('reject', $request->request->get('token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');

            return $this->redirectToRoute('app_convention_my_administration');
        }

        $comments = trim((string) $request->request->get('comments', ''));
        try {
            $agreementWorkflow->apply($convention, $this->currentUser(), 'request_correction', $comments);
            $this->addFlash('warning', 'Une correction a été demandée par l’administration.');
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('app_convention_my_administration');
        }

        if ($convention->getStudent() !== null) {
            $notifService->conventionUpdated($convention->getStudent(), $convention->getTitle(), 'Correction demandée par l’administration', $convention->getId());
        }

        return $this->redirectToRoute('app_convention_my_administration');
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function currentStudent(): Student
    {
        $user = $this->getUser();
        if (!$user instanceof Student) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function currentCompanySupervisor(): CompanySupervisor
    {
        $user = $this->getUser();
        if (!$user instanceof CompanySupervisor) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function currentAcademicSupervisor(): AcademicSupervisor
    {
        $user = $this->getUser();
        if (!$user instanceof AcademicSupervisor) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function isLegacyDraft(Convention $convention): bool
    {
        return $convention->getWorkflowPlace() === 'draft'
            && $convention->getInternship() === null
            && $convention->getDecisions()->isEmpty();
    }
}
