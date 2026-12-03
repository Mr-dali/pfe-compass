<?php

namespace App\Tests\Service;

use App\Entity\Offer;
use App\Entity\OfferSkill;
use App\Entity\Skill;
use App\Service\SkillCatalogService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;

class SkillCatalogServiceTest extends TestCase
{
    public function testLegacyRequiredSkillsRemainVisibleAlongsideCatalogSkills(): void
    {
        $offer = (new Offer())->setRequiredSkills('Symfony, Docker');
        $offer->addSkill((new OfferSkill())->setSkill(new Skill('Symfony')));
        $offer->addSkill((new OfferSkill())->setSkill(new Skill('SQL')));

        self::assertSame(['Symfony', 'Docker', 'SQL'], $offer->getSkillNames());
    }

    public function testOfferSkillsAreNormalizedDeduplicatedAndLinked(): void
    {
        $query = $this->createMock(Query::class);
        $query->method('getOneOrNullResult')->willReturn(null);
        $builder = $this->createMock(QueryBuilder::class);
        $builder->method('select')->willReturnSelf();
        $builder->method('from')->willReturnSelf();
        $builder->method('where')->willReturnSelf();
        $builder->method('setParameter')->willReturnSelf();
        $builder->method('getQuery')->willReturn($query);

        $persisted = [];
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($builder);
        $em->expects(self::exactly(2))->method('persist')->willReturnCallback(
            static function (object $entity) use (&$persisted): void { $persisted[] = $entity; },
        );

        $offer = new Offer();
        (new SkillCatalogService($em))->syncOffer($offer, " Symfony, SQL ; symfony\n, ");

        self::assertCount(2, $offer->getSkills());
        self::assertSame(['Symfony', 'SQL'], array_map(
            static fn (OfferSkill $link): string => $link->getSkill()->getName(),
            $offer->getSkills()->toArray(),
        ));
        self::assertSame(2, count(array_filter($persisted, static fn (object $item): bool => $item instanceof Skill)));
    }
}
