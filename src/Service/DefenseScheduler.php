<?php

namespace App\Service;

use App\Entity\DefenseAvailability;
use App\Entity\DefenseEntity;
use App\Entity\DefenseRoom;
use App\Entity\PfeSubject;
use App\Entity\User;
use App\Repository\DefenseAvailabilityRepository;
use App\Repository\DefenseEntityRepository;
use App\Repository\DefenseRoomRepository;
use App\Repository\PfeSubjectRepository;
use Doctrine\ORM\EntityManagerInterface;

class DefenseScheduler
{
    public function __construct(
        private EntityManagerInterface $em,
        private PfeSubjectRepository $pfeSubjectRepo,
        private DefenseRoomRepository $defenseRoomRepo,
        private DefenseAvailabilityRepository $defenseAvailabilityRepo,
        private DefenseEntityRepository $defenseEntityRepo
    ) {
    }

    /**
     * Greedy heuristic for conflict-free defense scheduling.
     * 
     * Algorithm:
     * 1. Find all PFE subjects that need scheduling (Completed/Under Review status, no defense yet)
     * 2. For each PFE, collect required jury members (student, academic supervisor, company supervisor)
     * 3. Find common availability slots for all jury members
     * 4. Sort PFEs by number of available slots (fewest first — most constrained first)
     * 5. Assign room + time slot greedily, avoiding conflicts
     */
    public function schedule(): array
    {
        // Get PFE subjects that need scheduling
        $pfeSubjects = $this->pfeSubjectRepo->findBy([
            'status' => ['Completed', 'Under Review']
        ]);

        // Filter out those that already have a defense
        $toSchedule = [];
        foreach ($pfeSubjects as $pfe) {
            if ($pfe->getDefenses()->count() === 0) {
                $toSchedule[] = $pfe;
            }
        }

        if (empty($toSchedule)) {
            return ['scheduled' => 0, 'failed' => 0, 'details' => []];
        }

        // Get all rooms
        $rooms = $this->defenseRoomRepo->findAll();
        if (empty($rooms)) {
            return ['scheduled' => 0, 'failed' => count($toSchedule), 'details' => ['No rooms available']];
        }

        // For each PFE, compute jury members and available slots
        $pfeData = [];
        foreach ($toSchedule as $pfe) {
            $juryMembers = $this->getJuryMembers($pfe);
            $availableSlots = $this->getCommonSlots($juryMembers);
            
            $pfeData[] = [
                'pfe' => $pfe,
                'juryMembers' => $juryMembers,
                'availableSlots' => $availableSlots,
            ];
        }

        // Sort by number of available slots (fewest first — most constrained first)
        usort($pfeData, function ($a, $b) {
            return count($a['availableSlots']) <=> count($b['availableSlots']);
        });

        // Track occupied slots: date + time + room => true
        $occupiedRooms = []; // ['2024-06-01 09:00' => [roomId1, roomId2]]
        // Track occupied slots: date + time + userId => true
        $occupiedUsers = []; // ['2024-06-01 09:00' => [userId1, userId2]]

        $scheduled = 0;
        $failed = 0;
        $details = [];

        foreach ($pfeData as $data) {
            $pfe = $data['pfe'];
            $juryMembers = $data['juryMembers'];
            $availableSlots = $data['availableSlots'];

            if (empty($availableSlots)) {
                $failed++;
                $details[] = "Unable to schedule '{$pfe->getTitle()}': no common availability for jury members";
                continue;
            }

            $assigned = false;
            foreach ($availableSlots as $slot) {
                $slotKey = $slot['date']->format('Y-m-d') . ' ' . $slot['startTime']->format('H:i');

                // Check if any jury member is already booked at this slot
                $userConflict = false;
                foreach ($juryMembers as $member) {
                    if (isset($occupiedUsers[$slotKey]) && in_array($member->getId(), $occupiedUsers[$slotKey])) {
                        $userConflict = true;
                        break;
                    }
                }
                if ($userConflict) {
                    continue;
                }

                // Find an available room
                $roomAssigned = null;
                foreach ($rooms as $room) {
                    if (!isset($occupiedRooms[$slotKey]) || !in_array($room->getId(), $occupiedRooms[$slotKey])) {
                        $roomAssigned = $room;
                        break;
                    }
                }

                if ($roomAssigned === null) {
                    continue;
                }

                // Create defense
                $defense = new DefenseEntity();
                $defense->setPfeSubject($pfe);
                $defense->setDefenseDate(new \DateTime(
                    $slot['date']->format('Y-m-d') . ' ' . $slot['startTime']->format('H:i')
                ));
                $defense->setDefenseRoom($roomAssigned);
                foreach ($juryMembers as $member) {
                    $defense->addJuryMember($member);
                }

                $this->em->persist($defense);

                // Mark as occupied
                if (!isset($occupiedRooms[$slotKey])) {
                    $occupiedRooms[$slotKey] = [];
                }
                $occupiedRooms[$slotKey][] = $roomAssigned->getId();

                if (!isset($occupiedUsers[$slotKey])) {
                    $occupiedUsers[$slotKey] = [];
                }
                foreach ($juryMembers as $member) {
                    $occupiedUsers[$slotKey][] = $member->getId();
                }

                $scheduled++;
                $assigned = true;
                $details[] = "Scheduled '{$pfe->getTitle()}' on " . $slot['date']->format('d/m/Y') . ' at ' . $slot['startTime']->format('H:i');
                break;
            }

            if (!$assigned) {
                $failed++;
                $details[] = "Unable to schedule '{$pfe->getTitle()}': no available slot without conflicts";
            }
        }

        $this->em->flush();

        return [
            'scheduled' => $scheduled,
            'failed' => $failed,
            'details' => $details,
        ];
    }

    /**
     * Get the defenses that were just scheduled (called after schedule()).
     */
    public function getScheduledDefenses(): array
    {
        return $this->defenseRepo->findBy([], ['defenseDate' => 'ASC']);
    }

    /**
     * Get jury members for a PFE subject.
     */
    private function getJuryMembers(PfeSubject $pfe): array
    {
        $members = [];
        
        // Student
        $student = $pfe->getStudent();
        if ($student) {
            $members[] = $student;
        }

        // Academic supervisor
        $academic = $pfe->getAcademicSupervisor();
        if ($academic) {
            $members[] = $academic;
        }

        // Company supervisor
        $companySup = $pfe->getCompanySupervisor();
        if ($companySup) {
            $members[] = $companySup;
        }

        return $members;
    }

    /**
     * Find common availability slots for a group of users.
     * Returns array of ['date' => DateTime, 'startTime' => DateTime, 'endTime' => DateTime]
     */
    private function getCommonSlots(array $users): array
    {
        if (empty($users)) {
            return [];
        }

        // Get all availabilities for all users
        $allAvailabilities = [];
        foreach ($users as $user) {
            $availabilities = $this->defenseAvailabilityRepo->findByUser($user);
            foreach ($availabilities as $avail) {
                $dateKey = $avail->getDate()->format('Y-m-d');
                if (!isset($allAvailabilities[$dateKey])) {
                    $allAvailabilities[$dateKey] = [];
                }
                $allAvailabilities[$dateKey][$user->getId()][] = $avail;
            }
        }

        // Find common slots per date
        $commonSlots = [];
        foreach ($allAvailabilities as $dateStr => $userAvails) {
            // Check if all users have availability on this date
            if (count($userAvails) !== count($users)) {
                continue;
            }

            // Find overlapping time slots
            $date = new \DateTime($dateStr);
            
            // Get all unique start times
            $allStartTimes = [];
            foreach ($userAvails as $userId => $avails) {
                foreach ($avails as $avail) {
                    $allStartTimes[] = $avail->getStartTime();
                }
            }
            
            // Sort start times
            usort($allStartTimes, function ($a, $b) {
                return $a <=> $b;
            });

            foreach ($allStartTimes as $startTime) {
                // Check if all users are available at this start time
                $allAvailable = true;
                $minEndTime = null;

                foreach ($users as $user) {
                    $found = false;
                    foreach ($userAvails[$user->getId()] ?? [] as $avail) {
                        if ($avail->getStartTime() <= $startTime && $avail->getEndTime() >= $startTime) {
                            $found = true;
                            if ($minEndTime === null || $avail->getEndTime() < $minEndTime) {
                                $minEndTime = $avail->getEndTime();
                            }
                            break;
                        }
                    }
                    if (!$found) {
                        $allAvailable = false;
                        break;
                    }
                }

                if ($allAvailable && $minEndTime !== null) {
                    // Defense duration: 1 hour
                    $endTime = clone $startTime;
                    $endTime->modify('+1 hour');
                    if ($endTime <= $minEndTime) {
                        $commonSlots[] = [
                            'date' => $date,
                            'startTime' => $startTime,
                            'endTime' => $endTime,
                        ];
                    }
                }
            }
        }

        return $commonSlots;
    }
}
