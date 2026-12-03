<?php

namespace App\Tests\Security;

use App\Entity\Company;
use App\Entity\CompanySupervisor;
use App\Entity\Offer;
use App\Entity\Student;
use App\Enum\OfferStatus;
use App\Security\OfferVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class OfferVoterTest extends TestCase
{
    public function testCompanySupervisorCanManageOwnOfferOnly(): void
    {
        $company = (new Company())->setName('Company A');
        $otherCompany = (new Company())->setName('Company B');
        $supervisor = (new CompanySupervisor())
            ->setEmail('supervisor@example.test')
            ->setFirstName('Test')
            ->setLastName('Supervisor')
            ->setCompany($company);
        $token = new UsernamePasswordToken($supervisor, 'main', $supervisor->getRoles());
        $voter = new OfferVoter();
        $ownOffer = (new Offer())
            ->setTitle('Own offer')
            ->setDescription('Description')
            ->setCompany($company);
        $otherOffer = (new Offer())
            ->setTitle('Other offer')
            ->setDescription('Description')
            ->setCompany($otherCompany);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $ownOffer, [OfferVoter::MANAGE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $otherOffer, [OfferVoter::MANAGE]));
    }

    public function testStudentCanViewPublishedOffersButNotDrafts(): void
    {
        $student = (new Student())
            ->setEmail('student@example.test')
            ->setFirstName('Test')
            ->setLastName('Student');
        $token = new UsernamePasswordToken($student, 'main', $student->getRoles());
        $voter = new OfferVoter();
        $publishedOffer = (new Offer())
            ->setTitle('Published')
            ->setDescription('Description')
            ->setCompany(new Company())
            ->setStatus(OfferStatus::PUBLISHED);
        $draftOffer = (new Offer())
            ->setTitle('Draft')
            ->setDescription('Description')
            ->setCompany(new Company())
            ->setStatus(OfferStatus::DRAFT);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $publishedOffer, [OfferVoter::APPLY]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $draftOffer, [OfferVoter::APPLY]));
    }
}
