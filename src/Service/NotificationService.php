<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class NotificationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private NotificationRepository $notificationRepo,
        private MailerInterface $mailer,
    ) {
    }

    /**
     * Create a notification for a user.
     */
    public function create(
        User $user,
        string $type,
        string $title,
        string $message,
        ?string $relatedEntity = null,
        ?int $relatedId = null
    ): Notification {
        $emailAddress = $user->getEmail();
        if ($emailAddress === null || $emailAddress === '') {
            throw new \LogicException('Une adresse e-mail est nécessaire pour envoyer la notification.');
        }

        $notification = new Notification();
        $notification->setUser($user);
        $notification->setType($type);
        $notification->setTitle($title);
        $notification->setMessage($message);
        $notification->setRelatedEntity($relatedEntity);
        $notification->setRelatedId($relatedId);
        $this->em->persist($notification);
        $this->em->flush();

        $this->mailer->send(
            (new Email())
                ->from(new Address('no-reply@pfe-compass.test', 'PFE Compass'))
                ->to($emailAddress)
                ->subject($title)
                ->text($message),
        );

        return $notification;
    }

    /**
     * PFE assigned to student.
     */
    public function pfeAssigned(User $student, string $pfeTitle, int $pfeId): void
    {
        $this->create(
            $student,
            'pfe_assigned',
            'Nouveau sujet PFE assigné',
            "Vous avez été assigné au sujet : {$pfeTitle}",
            'PfeSubject',
            $pfeId
        );
    }

    /**
     * PFE status changed.
     */
    public function pfeStatusChanged(User $student, string $pfeTitle, string $newStatus, int $pfeId): void
    {
        $this->create(
            $student,
            'pfe_status',
            'Statut PFE modifié',
            "Le statut de '{$pfeTitle}' a changé : {$newStatus}",
            'PfeSubject',
            $pfeId
        );
    }

    /**
     * Milestone due soon.
     */
    public function milestoneDue(User $user, string $milestoneTitle, string $dueDate, int $milestoneId): void
    {
        $this->create(
            $user,
            'milestone_due',
            'Jalon à venir',
            "Le jalon '{$milestoneTitle}' est dû le {$dueDate}",
            'Milestone',
            $milestoneId
        );
    }

    /**
     * Defense scheduled.
     */
    public function defenseScheduled(User $user, string $pfeTitle, string $defenseDate, int $defenseId): void
    {
        $this->create(
            $user,
            'defense_scheduled',
            'Soutenance planifiée',
            "La soutenance de '{$pfeTitle}' est prévue le {$defenseDate}",
            'DefenseEntity',
            $defenseId
        );
    }

    /**
     * Application accepted/rejected.
     */
    public function applicationResult(User $student, string $offerTitle, string $result, int $applicationId): void
    {
        $title = $result === 'Accepted' ? 'Candidature acceptée' : 'Candidature rejetée';
        $message = $result === 'Accepted'
            ? "Votre candidature pour '{$offerTitle}' a été acceptée !"
            : "Votre candidature pour '{$offerTitle}' a été rejetée.";
        $this->create($student, 'application', $title, $message, 'Application', $applicationId);
    }

    /**
     * Convention status changed.
     */
    public function conventionUpdated(User $user, string $conventionTitle, string $newStatus, int $conventionId): void
    {
        $this->create(
            $user,
            'convention',
            'Convention mise à jour',
            "La convention '{$conventionTitle}' est maintenant : {$newStatus}",
            'Convention',
            $conventionId
        );
    }

    /**
     * Risk alert for student.
     */
    public function riskAlert(User $student, int $score, string $level, int $riskScoreId): void
    {
        $this->create(
            $student,
            'risk_alert',
            'Alerte de risque',
            "Votre score de risque est de {$score}/100 ({$level}). Contactez votre encadrant.",
            'RiskScore',
            $riskScoreId
        );
    }

    /**
     * Mark a notification as read.
     */
    public function markRead(Notification $notification): void
    {
        $notification->setRead(true);
        $this->em->flush();
    }

    /**
     * Mark all notifications for a user as read.
     */
    public function markAllRead(User $user): void
    {
        $this->notificationRepo->markAllRead($user);
    }

    /**
     * Get unread count for a user.
     */
    public function getUnreadCount(User $user): int
    {
        return $this->notificationRepo->countUnreadByUser($user);
    }

    /**
     * Get recent notifications for a user.
     */
    public function getRecent(User $user, int $limit = 20): array
    {
        return $this->notificationRepo->findByUser($user, $limit);
    }
}
