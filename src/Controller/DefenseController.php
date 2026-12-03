<?php

namespace App\Controller;

use App\Entity\DefenseAvailability;
use App\Entity\DefenseEntity;
use App\Entity\DefenseRoom;
use App\Entity\Student;
use App\Entity\User;
use App\Enum\DefenseStatus;
use App\Enum\JuryRole;
use App\Form\DefenseAvailabilityType;
use App\Form\DefenseRescheduleType;
use App\Form\DefenseRoomType;
use App\Repository\DefenseAvailabilityRepository;
use App\Repository\DefenseEntityRepository;
use App\Repository\DefenseRoomRepository;
use App\Repository\UserRepository;
use App\Service\DefenseScheduler;
use App\Service\DefenseWorkflow;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/defense')]
class DefenseController extends AbstractController
{
    #[Route('/rooms', name: 'app_defense_room_index')]
    public function roomIndex(DefenseRoomRepository $repo): Response
    {
        $this->denyUnlessDefenseManager();

        return $this->render('defense/room_index.html.twig', ['rooms' => $repo->findAll()]);
    }

    #[Route('/rooms/new', name: 'app_defense_room_new')]
    public function roomNew(): Response
    {
        $this->denyUnlessDefenseManager();
        $form = $this->createForm(DefenseRoomType::class);

        return $this->render('defense/room_form.html.twig', ['form' => $form, 'room' => null]);
    }

    #[Route('/rooms/create', name: 'app_defense_room_create', methods: ['POST'])]
    public function roomCreate(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessDefenseManager();
        $room = new DefenseRoom();
        $form = $this->createForm(DefenseRoomType::class, $room);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($room);
            $em->flush();
            $this->addFlash('success', 'Salle ajoutée avec succès.');

            return $this->redirectToRoute('app_defense_room_index');
        }

        return $this->render('defense/room_form.html.twig', ['form' => $form, 'room' => $room]);
    }

    #[Route('/rooms/{id}/edit', name: 'app_defense_room_edit', requirements: ['id' => '\d+'])]
    public function roomEdit(DefenseRoom $room): Response
    {
        $this->denyUnlessDefenseManager();
        $form = $this->createForm(DefenseRoomType::class, $room);

        return $this->render('defense/room_form.html.twig', ['form' => $form, 'room' => $room]);
    }

    #[Route('/rooms/{id}/update', name: 'app_defense_room_update', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function roomUpdate(Request $request, DefenseRoom $room, EntityManagerInterface $em): Response
    {
        $this->denyUnlessDefenseManager();
        $form = $this->createForm(DefenseRoomType::class, $room);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Salle modifiée avec succès.');

            return $this->redirectToRoute('app_defense_room_index');
        }

        return $this->render('defense/room_form.html.twig', ['form' => $form, 'room' => $room]);
    }

    #[Route('/rooms/{id}/delete', name: 'app_defense_room_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function roomDelete(Request $request, DefenseRoom $room, EntityManagerInterface $em): Response
    {
        $this->denyUnlessDefenseManager();
        if (!$this->isCsrfTokenValid('delete', $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');

            return $this->redirectToRoute('app_defense_room_index');
        }

        $em->remove($room);
        $em->flush();
        $this->addFlash('success', 'Salle supprimée.');

        return $this->redirectToRoute('app_defense_room_index');
    }

    #[Route('/availabilities', name: 'app_defense_availability_index')]
    public function availabilityIndex(DefenseAvailabilityRepository $repo): Response
    {
        $this->denyUnlessAvailabilityActor();
        $availabilities = $this->canManageAllAvailabilities()
            ? $repo->findBy([], ['date' => 'ASC', 'startTime' => 'ASC'])
            : $repo->findByUser($this->currentUser());

        return $this->render('defense/availability_index.html.twig', [
            'availabilities' => $availabilities,
            'canManageAll' => $this->canManageAllAvailabilities(),
        ]);
    }

    #[Route('/availabilities/new', name: 'app_defense_availability_new')]
    public function availabilityNew(): Response
    {
        $this->denyUnlessAvailabilityActor();
        $form = $this->createForm(DefenseAvailabilityType::class, new DefenseAvailability(), [
            'allow_user_selection' => $this->canManageAllAvailabilities(),
        ]);

        return $this->render('defense/availability_form.html.twig', ['form' => $form]);
    }

    #[Route('/availabilities/create', name: 'app_defense_availability_create', methods: ['POST'])]
    public function availabilityCreate(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessAvailabilityActor();
        $availability = new DefenseAvailability();
        $canManageAll = $this->canManageAllAvailabilities();
        $form = $this->createForm(DefenseAvailabilityType::class, $availability, [
            'allow_user_selection' => $canManageAll,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$canManageAll) {
                $availability->setUser($this->currentUser());
            }
            $em->persist($availability);
            $em->flush();
            $this->addFlash('success', 'Disponibilité ajoutée.');

            return $this->redirectToRoute('app_defense_availability_index');
        }

        return $this->render('defense/availability_form.html.twig', ['form' => $form]);
    }

    #[Route('/availabilities/{id}/delete', name: 'app_defense_availability_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function availabilityDelete(
        Request $request,
        DefenseAvailability $availability,
        EntityManagerInterface $em,
    ): Response {
        $this->denyUnlessAvailabilityActor();
        if (!$this->canManageAllAvailabilities() && $availability->getUser() !== $this->currentUser()) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('delete', $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');

            return $this->redirectToRoute('app_defense_availability_index');
        }

        $em->remove($availability);
        $em->flush();
        $this->addFlash('success', 'Disponibilité supprimée.');

        return $this->redirectToRoute('app_defense_availability_index');
    }

    #[Route('/list', name: 'app_defense_index')]
    public function index(DefenseEntityRepository $repo): Response
    {
        $canManage = $this->canManageDefenses();
        $defenses = $canManage
            ? $repo->findBy([], ['defenseDate' => 'ASC'])
            : $repo->findVisibleTo($this->currentUser());

        return $this->render('defense/index.html.twig', [
            'defenses' => $defenses,
            'canManage' => $canManage,
        ]);
    }

    #[Route('/{id}', name: 'app_defense_show', requirements: ['id' => '\d+'])]
    public function show(DefenseEntity $defense): Response
    {
        $this->denyAccessUnlessGranted('DEFENSE_VIEW', $defense);

        return $this->render('defense/show.html.twig', [
            'defense' => $defense,
            'canManage' => $this->canManageDefenses(),
        ]);
    }

    #[Route('/{id}/jury', name: 'app_defense_jury', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function editJury(
        DefenseEntity $defense,
        Request $request,
        UserRepository $users,
        EntityManagerInterface $em,
    ): Response {
        $this->denyUnlessDefenseManager();
        if (!in_array($defense->getStatus(), [DefenseStatus::PLANNED, DefenseStatus::RESCHEDULED], true)) {
            throw $this->createAccessDeniedException('Le jury ne peut plus être modifié après publication.');
        }

        $assignments = [];
        foreach ($defense->getJuryAssignments() as $assignment) {
            $assignments[$assignment->getRole()->value] = $assignment->getUser();
        }

        $existingUserIds = array_map(
            static fn (User $user): ?int => $user->getId(),
            array_filter($assignments),
        );
        $eligibleUsers = array_values(array_filter(
            $users->findAll(),
            static fn (User $user): bool => !$user instanceof Student
                && ($user->isActive() || in_array($user->getId(), $existingUserIds, true)),
        ));

        if ($request->isMethod('POST')) {
            $token = $request->request->get('_token');
            $selections = $request->request->all('members');
            if (!is_string($token) || !$this->isCsrfTokenValid('jury_' . $defense->getId(), $token)) {
                $this->addFlash('error', 'Token CSRF invalide.');
            } elseif (!is_array($selections)) {
                $this->addFlash('error', 'Composition de jury invalide.');
            } else {
                $selected = [];
                $duplicate = false;
                foreach (JuryRole::cases() as $role) {
                    $value = $selections[$role->value] ?? '';
                    if ($value === '') {
                        continue;
                    }
                    if (!is_string($value) || !ctype_digit($value)) {
                        $duplicate = true;
                        break;
                    }
                    $user = $users->find((int) $value);
                    $currentRoleUser = $assignments[$role->value] ?? null;
                    $isExistingInactiveAssignment = $currentRoleUser?->getId() === $user?->getId();
                    if (!$user instanceof User || $user instanceof Student || (!$user->isActive() && !$isExistingInactiveAssignment)) {
                        $duplicate = true;
                        break;
                    }
                    if (isset($selected[$user->getId()])) {
                        $duplicate = true;
                        break;
                    }
                    $selected[$user->getId()] = [$user, $role];
                }

                if ($duplicate || $selected === []) {
                    $this->addFlash('error', 'Choisissez au moins un membre valide et distinct par rôle; les étudiants ne peuvent pas être membres du jury.');
                } else {
                    foreach ($defense->getJuryAssignments()->toArray() as $assignment) {
                        $defense->removeJuryAssignment($assignment);
                    }
                    foreach ($selected as [$user, $role]) {
                        $defense->addJuryAssignment($user, $role);
                    }
                    $em->flush();
                    $this->addFlash('success', 'La composition du jury a été enregistrée.');

                    return $this->redirectToRoute('app_defense_show', ['id' => $defense->getId()]);
                }
            }
        }

        return $this->render('defense/jury_form.html.twig', [
            'defense' => $defense,
            'roles' => JuryRole::cases(),
            'assignments' => $assignments,
            'users' => $eligibleUsers,
        ]);
    }

    #[Route('/schedule', name: 'app_defense_schedule', methods: ['POST'])]
    public function schedule(DefenseScheduler $scheduler, Request $request): Response
    {
        $this->denyUnlessDefenseManager();
        if (!$this->isCsrfTokenValid('schedule', $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');

            return $this->redirectToRoute('app_defense_index');
        }

        $result = $scheduler->schedule();
        $this->addFlash('success', "{$result['scheduled']} soutenance(s) planifiée(s), {$result['failed']} échec(s).");
        foreach ($result['details'] as $detail) {
            $this->addFlash('info', $detail);
        }

        return $this->redirectToRoute('app_defense_index');
    }

    #[Route('/publish', name: 'app_defense_publish', methods: ['POST'])]
    public function publish(
        Request $request,
        DefenseEntityRepository $repo,
        DefenseWorkflow $workflow,
        NotificationService $notifications,
        EntityManagerInterface $em,
    ): Response {
        $this->denyUnlessDefenseManager();
        if (!$this->isCsrfTokenValid('publish_schedule', $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');

            return $this->redirectToRoute('app_defense_index');
        }

        $defenses = $repo->findBy(
            ['status' => [DefenseStatus::PLANNED, DefenseStatus::RESCHEDULED]],
            ['defenseDate' => 'ASC'],
        );
        foreach ($defenses as $defense) {
            $workflow->publish($defense);
        }
        if ($defenses !== []) {
            $em->flush();
            foreach ($defenses as $defense) {
                $this->notifyParticipants($defense, $notifications);
            }
        }
        $this->addFlash('success', count($defenses) . ' soutenance(s) publiée(s).');

        return $this->redirectToRoute('app_defense_index');
    }

    #[Route('/{id}/reschedule', name: 'app_defense_reschedule', requirements: ['id' => '\d+'])]
    public function reschedule(
        Request $request,
        DefenseEntity $defense,
        DefenseScheduler $scheduler,
        DefenseWorkflow $workflow,
        NotificationService $notifications,
        EntityManagerInterface $em,
    ): Response {
        $this->denyUnlessDefenseManager();
        if (!in_array($defense->getStatus(), [DefenseStatus::PUBLISHED, DefenseStatus::RESCHEDULED], true)) {
            $this->addFlash('error', 'Seule une soutenance publiée peut être replanifiée.');

            return $this->redirectToRoute('app_defense_show', ['id' => $defense->getId()]);
        }

        $form = $this->createForm(DefenseRescheduleType::class, $defense);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if (!$scheduler->isSlotAvailable($defense)) {
                $form->addError(new FormError('Le créneau ne respecte pas les disponibilités ou entre en conflit avec une autre soutenance.'));
            } else {
                $workflow->reschedule($defense);
                $em->flush();
                $this->notifyParticipants($defense, $notifications);
                $this->addFlash('success', 'La soutenance a été replanifiée et les participants ont été notifiés.');

                return $this->redirectToRoute('app_defense_show', ['id' => $defense->getId()]);
            }
        }

        return $this->render('defense/reschedule.html.twig', ['form' => $form, 'defense' => $defense]);
    }

    #[Route('/{id}/complete', name: 'app_defense_complete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function complete(
        Request $request,
        DefenseEntity $defense,
        DefenseWorkflow $workflow,
        EntityManagerInterface $em,
    ): Response {
        $this->denyUnlessDefenseManager();
        if (!$this->isCsrfTokenValid('complete_' . $defense->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
        } elseif (in_array($defense->getStatus(), [DefenseStatus::PUBLISHED, DefenseStatus::RESCHEDULED], true)) {
            $workflow->complete($defense);
            $em->flush();
            $this->addFlash('success', 'La soutenance est terminée.');
        } else {
            $this->addFlash('error', 'Cette soutenance ne peut pas être terminée dans son état actuel.');
        }

        return $this->redirectToRoute('app_defense_show', ['id' => $defense->getId()]);
    }

    #[Route('/{id}/delete', name: 'app_defense_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, DefenseEntity $defense, EntityManagerInterface $em): Response
    {
        $this->denyUnlessDefenseManager();
        if (!$this->isCsrfTokenValid('delete', $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
        } elseif ($defense->getStatus() !== DefenseStatus::PLANNED) {
            $this->addFlash('error', 'Une soutenance publiée ne peut pas être supprimée.');
        } else {
            $em->remove($defense);
            $em->flush();
            $this->addFlash('success', 'Soutenance supprimée.');
        }

        return $this->redirectToRoute('app_defense_index');
    }

    private function denyUnlessDefenseManager(): void
    {
        if (!$this->canManageDefenses()) {
            throw $this->createAccessDeniedException();
        }
    }

    private function canManageDefenses(): bool
    {
        return $this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_ADMINISTRATION');
    }

    private function denyUnlessAvailabilityActor(): void
    {
        foreach ([
            'ROLE_ADMIN',
            'ROLE_ADMINISTRATION',
            'ROLE_STUDENT',
            'ROLE_ACADEMIC_SUPERVISOR',
            'ROLE_COMPANY_SUPERVISOR',
        ] as $role) {
            if ($this->isGranted($role)) {
                return;
            }
        }

        throw $this->createAccessDeniedException();
    }

    private function canManageAllAvailabilities(): bool
    {
        return $this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_ADMINISTRATION');
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function notifyParticipants(DefenseEntity $defense, NotificationService $notifications): void
    {
        $participants = $defense->getJuryMembers()->toArray();
        $student = $defense->getStudent();
        if ($student !== null) {
            $participants[] = $student;
        }

        $notified = [];
        $date = $defense->getDefenseDate()?->format('d/m/Y H:i') ?? '';
        foreach ($participants as $participant) {
            $key = $participant->getId() ?? spl_object_id($participant);
            if (isset($notified[$key])) {
                continue;
            }

            $notified[$key] = true;
            $notifications->defenseScheduled(
                $participant,
                (string) $defense->getPfeSubject()?->getTitle(),
                $date,
                (int) $defense->getId(),
            );
        }
    }
}
