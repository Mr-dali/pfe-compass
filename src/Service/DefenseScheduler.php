<?php

namespace App\Service;

use App\Entity\DefenseEntity;
use App\Entity\PfeSubject;
use App\Entity\User;
use App\Enum\DefenseStatus;
use App\Enum\JuryRole;
use App\Repository\DefenseAvailabilityRepository;
use App\Repository\DefenseEntityRepository;
use App\Repository\DefenseRoomRepository;
use App\Repository\PfeSubjectRepository;
use Doctrine\ORM\EntityManagerInterface;

class DefenseScheduler
{
    private const DEFENSE_DURATION_MINUTES = 60;
    private const SLOT_STEP_MINUTES = 15;

    /** @var DefenseEntity[] */
    private array $scheduledDefenses = [];

    public function __construct(
        private EntityManagerInterface $em,
        private PfeSubjectRepository $pfeSubjectRepo,
        private DefenseRoomRepository $defenseRoomRepo,
        private DefenseAvailabilityRepository $defenseAvailabilityRepo,
        private DefenseEntityRepository $defenseEntityRepo,
        private DefenseWorkflow $defenseWorkflow,
    ) {
    }

    public function schedule(): array
    {
        $this->scheduledDefenses = [];
        $pfeSubjects = $this->pfeSubjectRepo->findBy(['status' => ['Completed', 'Under Review']]);
        $toSchedule = array_values(array_filter(
            $pfeSubjects,
            static fn (PfeSubject $pfe): bool => $pfe->getDefenses()->isEmpty(),
        ));

        if ($toSchedule === []) {
            return ['scheduled' => 0, 'failed' => 0, 'details' => []];
        }

        $rooms = $this->defenseRoomRepo->findAll();
        if ($rooms === []) {
            return ['scheduled' => 0, 'failed' => count($toSchedule), 'details' => ['Aucune salle disponible.']];
        }

        $pfeData = [];
        $details = [];
        foreach ($toSchedule as $pfe) {
            if ($pfe->getAcademicSupervisor() === null) {
                $details[] = "Impossible de planifier '{$pfe->getTitle()}' : aucun encadrant académique n’est assigné.";
                continue;
            }

            $juryMembers = $this->getJuryMembers($pfe);
            $availabilityMembers = array_map(static fn (array $member): User => $member[1], $juryMembers);
            if ($pfe->getStudent() !== null) {
                $availabilityMembers[] = $pfe->getStudent();
            }
            $pfeData[] = [
                'pfe' => $pfe,
                'juryMembers' => $juryMembers,
                'availableSlots' => $this->getCommonSlots($availabilityMembers),
            ];
        }

        usort(
            $pfeData,
            static fn (array $a, array $b): int => count($a['availableSlots']) <=> count($b['availableSlots']),
        );

        $reservations = $this->defenseEntityRepo->findAll();
        $scheduled = 0;
        $failed = count($details);

        foreach ($pfeData as $data) {
            /** @var PfeSubject $pfe */
            $pfe = $data['pfe'];
            /** @var User[] $juryMembers */
            $juryMembers = $data['juryMembers'];
            $availableSlots = $data['availableSlots'];

            if ($availableSlots === []) {
                $failed++;
                $details[] = "Impossible de planifier '{$pfe->getTitle()}' : aucune disponibilité commune pour le jury.";
                continue;
            }

            $assigned = false;
            foreach ($availableSlots as $slot) {
                foreach ($rooms as $room) {
                    if ($room->getCapacity() < count($juryMembers) + 1) {
                        continue;
                    }

                    $defense = new DefenseEntity();
                    $defense
                        ->setPfeSubject($pfe)
                        ->setDefenseDate(new \DateTime(
                            $slot['date']->format('Y-m-d') . ' ' . $slot['startTime']->format('H:i'),
                        ))
                        ->setDefenseRoom($room);

                    foreach ($juryMembers as [$role, $member]) {
                        $defense->addJuryAssignment($member, $role);
                    }

                    if (!$this->isConflictFree($defense, $reservations)) {
                        continue;
                    }

                    $this->defenseWorkflow->plan($defense);
                    $this->em->persist($defense);
                    $reservations[] = $defense;
                    $this->scheduledDefenses[] = $defense;
                    $scheduled++;
                    $assigned = true;
                    $details[] = "Soutenance planifiée pour '{$pfe->getTitle()}' le "
                        . $slot['date']->format('d/m/Y') . ' à ' . $slot['startTime']->format('H:i') . '.';
                    break 2;
                }
            }

            if (!$assigned) {
                $failed++;
                $details[] = "Impossible de planifier '{$pfe->getTitle()}' : aucun créneau disponible sans conflit.";
            }
        }

        $this->em->flush();

        return ['scheduled' => $scheduled, 'failed' => $failed, 'details' => $details];
    }

    /**
     * Returns only the defenses created by the most recent schedule() call.
     *
     * @return DefenseEntity[]
     */
    public function getScheduledDefenses(): array
    {
        return $this->scheduledDefenses;
    }

    public function isSlotAvailable(DefenseEntity $candidate): bool
    {
        $date = $candidate->getDefenseDate();
        $juryMembers = $this->getDefenseMembers($candidate);

        if ($date === null || $candidate->getDefenseRoom() === null || $juryMembers === []
            || $candidate->getDefenseRoom()->getCapacity() < count($juryMembers)
            || $date < new \DateTimeImmutable()) {
            return false;
        }

        $start = $this->minutesAfterMidnight($date);
        $end = $start + self::DEFENSE_DURATION_MINUTES;
        foreach ($juryMembers as $member) {
            if (!$this->hasAvailability($member, $date, $start, $end)) {
                return false;
            }
        }

        return $this->isConflictFree($candidate, $this->defenseEntityRepo->findAll());
    }

    /**
     * @param User[] $users
     * @return array<int, array{date: \DateTimeImmutable, startTime: \DateTimeImmutable, endTime: \DateTimeImmutable}>
     */
    private function getCommonSlots(array $users): array
    {
        if ($users === []) {
            return [];
        }

        $availabilitiesByDate = [];
        foreach ($users as $user) {
            foreach ($this->defenseAvailabilityRepo->findByUser($user) as $availability) {
                $date = $availability->getDate();
                $start = $availability->getStartTime();
                $end = $availability->getEndTime();
                if ($date === null || $start === null || $end === null) {
                    continue;
                }

                $dateKey = $date->format('Y-m-d');
                $userKey = $this->userKey($user);
                $availabilitiesByDate[$dateKey][$userKey][] = [
                    'start' => $this->minutesAfterMidnight($start),
                    'end' => $this->minutesAfterMidnight($end),
                ];
            }
        }

        $slots = [];
        $now = new \DateTimeImmutable();
        foreach ($availabilitiesByDate as $dateString => $userWindows) {
            if ($dateString < (new \DateTimeImmutable('today'))->format('Y-m-d')) {
                continue;
            }

            $allUsersAvailable = true;
            foreach ($users as $user) {
                if (empty($userWindows[$this->userKey($user)])) {
                    $allUsersAvailable = false;
                    break;
                }
            }
            if (!$allUsersAvailable) {
                continue;
            }

            $candidateStarts = [];
            foreach ($userWindows as $windows) {
                foreach ($windows as $window) {
                    for (
                        $start = $window['start'];
                        $start + self::DEFENSE_DURATION_MINUTES <= $window['end'];
                        $start += self::SLOT_STEP_MINUTES
                    ) {
                        $candidateStarts[$start] = true;
                    }
                }
            }
            ksort($candidateStarts);

            foreach (array_keys($candidateStarts) as $start) {
                $end = $start + self::DEFENSE_DURATION_MINUTES;
                $candidateDateTime = (new \DateTimeImmutable($dateString))
                    ->setTime(intdiv($start, 60), $start % 60);
                if ($candidateDateTime < $now) {
                    continue;
                }

                $common = true;
                foreach ($users as $user) {
                    if (!$this->windowsContain($userWindows[$this->userKey($user)], $start, $end)) {
                        $common = false;
                        break;
                    }
                }
                if (!$common) {
                    continue;
                }

                $date = new \DateTimeImmutable($dateString);
                $slots[] = [
                    'date' => $date,
                    'startTime' => $this->timeFromMinutes($start),
                    'endTime' => $this->timeFromMinutes($end),
                ];
            }
        }

        usort(
            $slots,
            static fn (array $a, array $b): int => [$a['date']->format('Y-m-d'), $a['startTime']->format('H:i')]
                <=> [$b['date']->format('Y-m-d'), $b['startTime']->format('H:i')],
        );

        return $slots;
    }

    private function hasAvailability(User $user, \DateTimeInterface $date, int $start, int $end): bool
    {
        foreach ($this->defenseAvailabilityRepo->findByUser($user) as $availability) {
            if ($availability->getDate()?->format('Y-m-d') !== $date->format('Y-m-d')) {
                continue;
            }

            $windowStart = $availability->getStartTime();
            $windowEnd = $availability->getEndTime();
            if ($windowStart !== null && $windowEnd !== null
                && $this->minutesAfterMidnight($windowStart) <= $start
                && $this->minutesAfterMidnight($windowEnd) >= $end) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array{start: int, end: int}[] $windows
     */
    private function windowsContain(array $windows, int $start, int $end): bool
    {
        foreach ($windows as $window) {
            if ($window['start'] <= $start && $window['end'] >= $end) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param DefenseEntity[] $reservations
     */
    private function isConflictFree(DefenseEntity $candidate, array $reservations): bool
    {
        $candidateDate = $candidate->getDefenseDate();
        $candidateRoom = $candidate->getDefenseRoom();
        if ($candidateDate === null || $candidateRoom === null) {
            return false;
        }

        $candidateStart = $this->minutesAfterMidnight($candidateDate);
        $candidateEnd = $candidateStart + self::DEFENSE_DURATION_MINUTES;
        $candidateMembers = $this->getDefenseMembers($candidate);

        foreach ($reservations as $reservation) {
            if ($reservation === $candidate
                || ($candidate->getId() !== null && $reservation->getId() === $candidate->getId())
                || in_array($reservation->getStatus(), [DefenseStatus::COMPLETED, DefenseStatus::CANCELLED], true)) {
                continue;
            }

            $reservedDate = $reservation->getDefenseDate();
            if ($reservedDate === null || $reservedDate->format('Y-m-d') !== $candidateDate->format('Y-m-d')) {
                continue;
            }

            $reservedStart = $this->minutesAfterMidnight($reservedDate);
            $overlaps = $candidateStart < $reservedStart + self::DEFENSE_DURATION_MINUTES
                && $reservedStart < $candidateEnd;
            if (!$overlaps) {
                continue;
            }

            $reservedRoom = $reservation->getDefenseRoom();
            $sameRoom = $reservedRoom === $candidateRoom
                || ($reservedRoom !== null && $reservedRoom->getId() !== null
                    && $reservedRoom->getId() === $candidateRoom->getId());
            if ($sameRoom
                || $this->shareMember($candidateMembers, $this->getDefenseMembers($reservation))) {
                return false;
            }
        }

        return true;
    }

    /** @return array<array{JuryRole, User}> */
    private function getJuryMembers(PfeSubject $pfe): array
    {
        $members = [];
        if ($pfe->getAcademicSupervisor() !== null) {
            $members[] = [JuryRole::ACADEMIC_SUPERVISOR, $pfe->getAcademicSupervisor()];
        }
        if ($pfe->getCompanySupervisor() !== null) {
            $members[] = [JuryRole::COMPANY_SUPERVISOR, $pfe->getCompanySupervisor()];
        }

        return $members;
    }

    /**
     * @return User[]
     */
    private function getDefenseMembers(DefenseEntity $defense): array
    {
        $members = $defense->getJuryMembers()->toArray();
        $student = $defense->getStudent();
        if ($student !== null && !in_array($student, $members, true)) {
            $members[] = $student;
        }

        return $members;
    }

    /**
     * @param User[] $first
     * @param User[] $second
     */
    private function shareMember(array $first, array $second): bool
    {
        foreach ($first as $firstMember) {
            foreach ($second as $secondMember) {
                if ($firstMember === $secondMember
                    || ($firstMember->getId() !== null && $firstMember->getId() === $secondMember->getId())) {
                    return true;
                }
            }
        }

        return false;
    }

    private function userKey(User $user): string
    {
        return $user->getId() === null ? 'new-' . spl_object_id($user) : 'id-' . $user->getId();
    }

    private function minutesAfterMidnight(\DateTimeInterface $time): int
    {
        return ((int) $time->format('H') * 60) + (int) $time->format('i');
    }

    private function timeFromMinutes(int $minutes): \DateTimeImmutable
    {
        return new \DateTimeImmutable(sprintf('1970-01-01 %02d:%02d', intdiv($minutes, 60), $minutes % 60));
    }
}
