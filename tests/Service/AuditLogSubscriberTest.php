<?php

namespace App\Tests\Service;

use App\Entity\Offer;
use App\Service\AuditLogSubscriber;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class AuditLogSubscriberTest extends TestCase
{
    public function testOfferMutationWritesActorTargetActionAndTimestamp(): void
    {
        $offer = new Offer();
        $id = new \ReflectionProperty(Offer::class, 'id');
        $id->setValue($offer, 17);

        $connection = $this->createMock(Connection::class);
        $connection->method('transactional')->willReturnCallback(
            static fn (\Closure $callback) => $callback($connection),
        );
        $connection->expects(self::once())->method('insert')->with(
            'audit_log',
            self::callback(static function (array $row): bool {
                return $row['actor_id'] === null
                    && $row['target_type'] === 'Offer'
                    && $row['target_id'] === '17'
                    && $row['action'] === 'CREATED'
                    && $row['created_at'] instanceof \DateTimeImmutable;
            }),
            self::anything(),
        )->willReturn(1);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $tokens = $this->createMock(TokenStorageInterface::class);
        $tokens->method('getToken')->willReturn(null);

        $subscriber = new AuditLogSubscriber($tokens);
        $subscriber->postPersist(new LifecycleEventArgs($offer, $entityManager));
        $subscriber->postFlush(new PostFlushEventArgs($entityManager));
    }
}
