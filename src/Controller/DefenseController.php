<?php

namespace App\Controller;

use App\Entity\DefenseAvailability;
use App\Entity\DefenseEntity;
use App\Entity\DefenseRoom;
use App\Entity\User;
use App\Form\DefenseAvailabilityType;
use App\Form\DefenseRoomType;
use App\Repository\DefenseAvailabilityRepository;
use App\Repository\DefenseEntityRepository;
use App\Repository\DefenseRoomRepository;
use App\Repository\UserRepository;
use App\Service\DefenseScheduler;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/defense')]
class DefenseController extends AbstractController
{
    // ==================== ROOMS ====================

    #[Route('/rooms', name: 'app_defense_room_index')]
    public function roomIndex(DefenseRoomRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return $this->render('defense/room_index.html.twig', [
            'rooms' => $repo->findAll(),
        ]);
    }

    #[Route('/rooms/new', name: 'app_defense_room_new')]
    public function roomNew(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $form = $this->createForm(DefenseRoomType::class);
        return $this->render('defense/room_form.html.twig', ['form' => $form, 'room' => null]);
    }

    #[Route('/rooms/create', name: 'app_defense_room_create', methods: ['POST'])]
    public function roomCreate(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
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
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $form = $this->createForm(DefenseRoomType::class, $room);
        return $this->render('defense/room_form.html.twig', ['form' => $form, 'room' => $room]);
    }

    #[Route('/rooms/{id}/update', name: 'app_defense_room_update', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function roomUpdate(Request $request, DefenseRoom $room, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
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
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_defense_room_index');
        }
        $em->remove($room);
        $em->flush();
        $this->addFlash('success', 'Salle supprimée.');
        return $this->redirectToRoute('app_defense_room_index');
    }

    // ==================== AVAILABILITIES ====================

    #[Route('/availabilities', name: 'app_defense_availability_index')]
    public function availabilityIndex(DefenseAvailabilityRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return $this->render('defense/availability_index.html.twig', [
            'availabilities' => $repo->findAll(),
        ]);
    }

    #[Route('/availabilities/new', name: 'app_defense_availability_new')]
    public function availabilityNew(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $form = $this->createForm(DefenseAvailabilityType::class);
        return $this->render('defense/availability_form.html.twig', ['form' => $form, 'availability' => null]);
    }

    #[Route('/availabilities/create', name: 'app_defense_availability_create', methods: ['POST'])]
    public function availabilityCreate(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $avail = new DefenseAvailability();
        $form = $this->createForm(DefenseAvailabilityType::class, $avail);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($avail);
            $em->flush();
            $this->addFlash('success', 'Disponibilité ajoutée.');
            return $this->redirectToRoute('app_defense_availability_index');
        }
        return $this->render('defense/availability_form.html.twig', ['form' => $form, 'availability' => $avail]);
    }

    #[Route('/availabilities/{id}/delete', name: 'app_defense_availability_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function availabilityDelete(Request $request, DefenseAvailability $avail, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_defense_availability_index');
        }
        $em->remove($avail);
        $em->flush();
        $this->addFlash('success', 'Disponibilité supprimée.');
        return $this->redirectToRoute('app_defense_availability_index');
    }

    // ==================== DEFENSES ====================

    #[Route('/list', name: 'app_defense_index')]
    public function index(DefenseEntityRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return $this->render('defense/index.html.twig', [
            'defenses' => $repo->findBy([], ['defenseDate' => 'ASC']),
        ]);
    }

    #[Route('/{id}', name: 'app_defense_show', requirements: ['id' => '\d+'])]
    public function show(DefenseEntity $defense): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return $this->render('defense/show.html.twig', ['defense' => $defense]);
    }

    #[Route('/schedule', name: 'app_defense_schedule', methods: ['POST'])]
    public function schedule(DefenseScheduler $scheduler, Request $request, NotificationService $notifService, DefenseEntityRepository $defenseRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('schedule', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_defense_index');
        }
        $result = $scheduler->schedule();

        // Send notifications to all jury members for newly scheduled defenses
        $defenses = $scheduler->getScheduledDefenses();
        foreach ($defenses as $defense) {
            $dateStr = $defense->getDefenseDate() ? $defense->getDefenseDate()->format('d/m/Y H:i') : '';
            foreach ($defense->getJuryMembers() as $juryMember) {
                $notifService->defenseScheduled($juryMember, $defense->getPfeSubject()->getTitle(), $dateStr, $defense->getId());
            }
        }

        $this->addFlash('success', "{$result['scheduled']} soutenance(s) planifiée(s), {$result['failed']} échec(s).");
        $this->addFlash('info', implode('<br>', $result['details']));
        return $this->redirectToRoute('app_defense_index');
    }

    #[Route('/{id}/delete', name: 'app_defense_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, DefenseEntity $defense, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_defense_index');
        }
        $em->remove($defense);
        $em->flush();
        $this->addFlash('success', 'Soutenance supprimée.');
        return $this->redirectToRoute('app_defense_index');
    }
}
