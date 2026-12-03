<?php

namespace App\Service;

use App\Entity\Application;
use App\Entity\Convention;
use App\Entity\Deliverable;
use App\Entity\DefenseAvailability;
use App\Entity\DefenseEntity;
use App\Entity\DefenseRoom;
use App\Entity\Internship;
use App\Entity\Milestone;
use App\Entity\Offer;
use App\Entity\OfferSkill;
use App\Entity\PfeSubject;
use App\Entity\StudentSkill;
use App\Entity\Comment;
use App\Entity\User;
use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class AuditLogSubscriber implements EventSubscriber
{
    private array $pending = [];

    public function __construct(private TokenStorageInterface $tokens)
    {
    }

    public function getSubscribedEvents(): array
    {
        return [Events::postPersist, Events::postUpdate, Events::postRemove, Events::postFlush];
    }

    public function postPersist(LifecycleEventArgs $args): void { $this->queue($args, 'CREATED'); }
    public function postUpdate(LifecycleEventArgs $args): void { $this->queue($args, 'UPDATED'); }
    public function postRemove(LifecycleEventArgs $args): void { $this->queue($args, 'DELETED'); }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if ($this->pending === []) {
            return;
        }

        $events = array_values($this->pending);
        $manager = $args->getObjectManager();
        if (!$manager instanceof EntityManagerInterface) {
            return;
        }

        $actor = $this->tokens->getToken()?->getUser();
        $actor = $actor instanceof User ? $actor : null;
        $connection = $manager->getConnection();
        $connection->transactional(function (\Doctrine\DBAL\Connection $connection) use ($events, $actor): void {
            foreach ($events as [$type, $id, $action]) {
                $connection->insert('audit_log', [
                    'actor_id' => $actor?->getId(),
                    'target_type' => $type,
                    'target_id' => $id,
                    'action' => $action,
                    'created_at' => new \DateTimeImmutable(),
                ], [
                    'actor_id' => Types::INTEGER,
                    'target_type' => Types::STRING,
                    'target_id' => Types::STRING,
                    'action' => Types::STRING,
                    'created_at' => Types::DATETIME_IMMUTABLE,
                ]);
            }
        });
        $this->pending = [];
    }

    private function queue(LifecycleEventArgs $args, string $action): void
    {
        $entity = $args->getObject();
        $audited = $entity instanceof Offer
            || $entity instanceof OfferSkill
            || $entity instanceof StudentSkill
            || $entity instanceof Comment
            || $entity instanceof Application
            || $entity instanceof Convention
            || $entity instanceof Internship
            || $entity instanceof Milestone
            || $entity instanceof Deliverable
            || $entity instanceof PfeSubject
            || $entity instanceof DefenseEntity
            || $entity instanceof DefenseRoom
            || $entity instanceof DefenseAvailability;
        $audited = $audited || $entity instanceof \App\Entity\JuryAssignment;
        if (!$audited) {
            return;
        }

        $target = match (true) {
            $entity instanceof OfferSkill => $entity->getOffer(),
            $entity instanceof StudentSkill => $entity->getStudent(),
            $entity instanceof \App\Entity\JuryAssignment => $entity->getDefense(),
            default => $entity,
        };
        if ($target === null) {
            return;
        }
        $id = method_exists($target, 'getId') ? $target->getId() : null;
        if ($id === null) {
            return;
        }
        $type = match (true) {
            $entity instanceof OfferSkill => 'Offer',
            $entity instanceof StudentSkill => 'Student',
            $entity instanceof \App\Entity\JuryAssignment => 'DefenseEntity',
            default => (new \ReflectionClass($entity))->getShortName(),
        };
        $key = $type.':'.$id.':'.$action;
        $this->pending[$key] = [$type, (string) $id, $action];
    }
}
