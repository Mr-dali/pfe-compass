<?php

namespace App\Service;

use App\Entity\Offer;
use App\Entity\OfferSkill;
use App\Entity\Skill;
use App\Entity\Student;
use App\Entity\StudentSkill;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\UnicodeString;

class SkillCatalogService
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function syncStudent(Student $student, ?string $names): void
    {
        $skills = $this->resolve($names);
        foreach ($student->getSkills()->toArray() as $link) {
            if (!in_array($link->getSkill(), $skills, true)) {
                $student->removeSkill($link);
                $this->entityManager->remove($link);
            }
        }
        foreach ($skills as $skill) {
            $exists = false;
            foreach ($student->getSkills() as $link) {
                if ($link->getSkill() === $skill) { $exists = true; break; }
            }
            if (!$exists) {
                $student->addSkill((new StudentSkill())->setSkill($skill));
            }
        }
    }

    public function syncOffer(Offer $offer, ?string $names): void
    {
        $skills = $this->resolve($names);
        foreach ($offer->getSkills()->toArray() as $link) {
            if (!in_array($link->getSkill(), $skills, true)) {
                $offer->removeSkill($link);
                $this->entityManager->remove($link);
            }
        }
        foreach ($skills as $skill) {
            $exists = false;
            foreach ($offer->getSkills() as $link) {
                if ($link->getSkill() === $skill) { $exists = true; break; }
            }
            if (!$exists) {
                $offer->addSkill((new OfferSkill())->setSkill($skill));
            }
        }
    }

    private function resolve(?string $names): array
    {
        $normalized = [];
        foreach (preg_split('/[,;\r\n]+/', (string) $names) ?: [] as $name) {
            $name = trim($name);
            if ($name !== '' && (new UnicodeString($name))->length() <= 80) {
                $key = (new UnicodeString($name))->lower()->toString();
                $normalized[$key] ??= $name;
            }
        }

        $result = [];
        foreach ($normalized as $key => $name) {
            $skill = $this->entityManager->createQueryBuilder()
                ->select('s')
                ->from(Skill::class, 's')
                ->where('LOWER(s.name) = :name')
                ->setParameter('name', $key)
                ->getQuery()
                ->getOneOrNullResult();
            if (!$skill instanceof Skill) {
                $skill = new Skill($name);
                $this->entityManager->persist($skill);
            }
            $result[] = $skill;
        }

        return $result;
    }
}
