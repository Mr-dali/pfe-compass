<?php

namespace App\Controller;

use App\Entity\AcademicSupervisor;
use App\Entity\CompanySupervisor;
use App\Entity\Deliverable;
use App\Entity\Milestone;
use App\Entity\PfeSubject;
use App\Entity\Student;
use App\Enum\MilestoneStatus;
use App\Form\MilestoneType;
use App\Repository\MilestoneRepository;
use App\Repository\PfeSubjectRepository;
use App\Security\MilestoneVoter;
use App\Service\MilestoneWorkflow;
use App\Service\JournalService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManager;

#[Route('/milestones')]
class MilestoneController extends AbstractController
{
    #[Route('/admin', name: 'app_milestone_index', methods: ['GET'])]
    public function index(MilestoneRepository $repository, PfeSubjectRepository $pfeSubjects): Response
    {
        $this->denyAccessUnlessGranted(['ROLE_ADMIN', 'ROLE_ADMINISTRATION']);

        return $this->render('milestone/index.html.twig', [
            'milestones' => $repository->findBy([], ['dueDate' => 'ASC']),
            'pfeSubjects' => $pfeSubjects->findBy([], ['title' => 'ASC']),
        ]);
    }

    #[Route('/admin/{id}', name: 'app_milestone_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Milestone $milestone): Response
    {
        $this->denyAccessUnlessGranted(MilestoneVoter::VIEW, $milestone);

        return $this->render('milestone/show.html.twig', [
            'milestone' => $milestone,
            'uploadCandidate' => (new Deliverable())->setMilestone($milestone),
        ]);
    }

    #[Route('/subject/{id}/new', name: 'app_milestone_new', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function new(PfeSubject $pfeSubject, Request $request, EntityManagerInterface $em, JournalService $journal): Response
    {
        $this->denyAccessUnlessGranted(MilestoneVoter::CREATE, $pfeSubject);
        $milestone = (new Milestone())->setPfeSubject($pfeSubject);
        $form = $this->createForm(MilestoneType::class, $milestone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $journal->record($pfeSubject, 'Jalon créé', $this->currentUser(), $milestone->getTitle());
            $em->persist($milestone);
            $em->flush();
            $this->addFlash('success', 'Jalon créé et planifié.');

            return $this->redirectToRoute('app_milestone_show', ['id' => $milestone->getId()]);
        }

        return $this->render('milestone/new.html.twig', [
            'form' => $form,
            'pfeSubject' => $pfeSubject,
            'milestone' => $milestone,
        ]);
    }

    #[Route('/admin/{id}/edit', name: 'app_milestone_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Milestone $milestone, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(MilestoneVoter::MANAGE, $milestone);
        if ($milestone->getStatus() !== MilestoneStatus::PLANNED) {
            $this->addFlash('warning', 'Seul un jalon planifié peut être modifié.');

            return $this->redirectToRoute('app_milestone_show', ['id' => $milestone->getId()]);
        }

        $form = $this->createForm(MilestoneType::class, $milestone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $milestone->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();
            $this->addFlash('success', 'Jalon modifié.');

            return $this->redirectToRoute('app_milestone_show', ['id' => $milestone->getId()]);
        }

        return $this->render('milestone/edit.html.twig', [
            'milestone' => $milestone,
            'form' => $form,
        ]);
    }

    #[Route('/admin/{id}/delete', name: 'app_milestone_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Milestone $milestone,
        Request $request,
        EntityManagerInterface $em,
        CsrfTokenManager $csrfTokenManager,
    ): Response {
        $this->denyAccessUnlessGranted(MilestoneVoter::MANAGE, $milestone);
        if ($milestone->getStatus() !== MilestoneStatus::PLANNED || !$milestone->getDeliverables()->isEmpty()) {
            $this->addFlash('error', 'Un jalon ouvert ou associé à des livrables ne peut pas être supprimé.');

            return $this->redirectToRoute('app_milestone_show', ['id' => $milestone->getId()]);
        }

        $token = $request->request->get('_token');
        if (!is_string($token) || !$csrfTokenManager->isTokenValid(new CsrfToken('delete', $token))) {
            $this->addFlash('error', 'Token CSRF invalide.');

            return $this->redirectToRoute('app_milestone_index');
        }

        $em->remove($milestone);
        $em->flush();
        $this->addFlash('success', 'Jalon supprimé.');

        return $this->redirectToRoute('app_milestone_index');
    }

    #[Route('/{id}/open', name: 'app_milestone_open', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function open(
        Milestone $milestone,
        Request $request,
        CsrfTokenManager $csrfTokenManager,
        MilestoneWorkflow $workflow,
        EntityManagerInterface $em,
    ): Response {
        $this->denyAccessUnlessGranted(MilestoneVoter::OPEN, $milestone);
        $token = $request->request->get('_token');
        if (!is_string($token) || !$csrfTokenManager->isTokenValid(new CsrfToken('open-milestone-'.$milestone->getId(), $token))) {
            $this->addFlash('error', 'Token CSRF invalide.');

            return $this->redirectToRoute('app_milestone_show', ['id' => $milestone->getId()]);
        }

        $workflow->open($milestone);
        $em->flush();
        $this->addFlash('success', 'Jalon ouvert aux dépôts.');

        return $this->redirectToRoute('app_milestone_show', ['id' => $milestone->getId()]);
    }

    #[Route('/my-milestones', name: 'app_milestone_my', methods: ['GET'])]
    public function myMilestones(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_STUDENT');
        $student = $this->getUser();
        if (!$student instanceof Student) {
            throw $this->createAccessDeniedException();
        }

        $milestones = [];
        foreach ($student->getPfeSubjects() as $pfeSubject) {
            foreach ($pfeSubject->getMilestones() as $milestone) {
                $milestones[] = $milestone;
            }
        }

        return $this->render('milestone/my_milestones.html.twig', [
            'milestones' => $milestones,
        ]);
    }

    #[Route('/supervisor/milestones', name: 'app_milestone_supervisor', methods: ['GET'])]
    public function supervisorMilestones(): Response
    {
        $user = $this->getUser();
        if (!$user instanceof AcademicSupervisor && !$user instanceof CompanySupervisor) {
            throw $this->createAccessDeniedException();
        }

        $pfeSubjects = $user->getPfeSubjects();
        $milestones = [];
        foreach ($pfeSubjects as $pfeSubject) {
            foreach ($pfeSubject->getMilestones() as $milestone) {
                $milestones[] = $milestone;
            }
        }

        return $this->render('milestone/supervisor_milestones.html.twig', [
            'milestones' => $milestones,
            'pfeSubjects' => $pfeSubjects,
        ]);
    }

    private function currentUser(): \App\Entity\User
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
