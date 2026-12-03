<?php

namespace App\Tests\Service;

use App\Entity\Student;
use App\Repository\NotificationRepository;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class NotificationServiceTest extends TestCase
{
    public function testCreatingAnInternalNotificationAlsoSendsAnEmail(): void
    {
        $student = (new Student())->setEmail('student@example.test');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist');
        $entityManager->expects(self::once())->method('flush');
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::callback(static function (Email $email): bool {
                self::assertSame('student@example.test', $email->getTo()[0]->getAddress());
                self::assertSame('Alerte de risque', $email->getSubject());
                self::assertSame('Score 72/100', $email->getTextBody());

                return true;
            }));

        $service = new NotificationService(
            $entityManager,
            $this->createMock(NotificationRepository::class),
            $mailer,
        );
        $notification = $service->create(
            $student,
            'risk_alert',
            'Alerte de risque',
            'Score 72/100',
            'RiskScore',
            42,
        );

        self::assertSame($student, $notification->getUser());
        self::assertSame('RiskScore', $notification->getRelatedEntity());
        self::assertSame(42, $notification->getRelatedId());
    }
}
