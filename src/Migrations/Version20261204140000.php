<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Symfony\Component\String\UnicodeString;

final class Version20261204140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add skill catalog, PFE comments and journal, and business audit logging.';
    }

    public function up(Schema $schema): void
    {
        $legacyOffers = $this->connection->fetchAllAssociative(
            'SELECT id, required_skills FROM offer WHERE required_skills IS NOT NULL AND required_skills <> \'\'',
        );
        $skills = [];
        $offerSkills = [];
        foreach ($legacyOffers as $offer) {
            foreach (preg_split('/[,;]+/', (string) $offer['required_skills']) ?: [] as $name) {
                $name = trim($name);
                if ($name === '' || (new UnicodeString($name))->length() > 80) {
                    continue;
                }
                $key = (new UnicodeString($name))->lower()->toString();
                $skills[$key] ??= $name;
                $offerSkills[(int) $offer['id']][$key] = true;
            }
        }

        $this->addSql(<<<'SQL'
            CREATE TABLE skill (
                id INT AUTO_INCREMENT NOT NULL,
                name VARCHAR(80) NOT NULL,
                UNIQUE INDEX uniq_skill_name (name),
                PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE student_skill (
                id INT AUTO_INCREMENT NOT NULL,
                student_id INT NOT NULL,
                skill_id INT NOT NULL,
                UNIQUE INDEX uniq_student_skill (student_id, skill_id),
                INDEX IDX_6BFA1A22CB944F1A (student_id),
                INDEX IDX_6BFA1A2255833D9C (skill_id),
                PRIMARY KEY(id),
                CONSTRAINT FK_6BFA1A22CB944F1A FOREIGN KEY (student_id) REFERENCES student (id) ON DELETE CASCADE,
                CONSTRAINT FK_6BFA1A2255833D9C FOREIGN KEY (skill_id) REFERENCES skill (id) ON DELETE CASCADE
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE offer_skill (
                id INT AUTO_INCREMENT NOT NULL,
                offer_id INT NOT NULL,
                skill_id INT NOT NULL,
                UNIQUE INDEX uniq_offer_skill (offer_id, skill_id),
                INDEX IDX_5B7A58B653C674EE (offer_id),
                INDEX IDX_5B7A58B655833D9C (skill_id),
                PRIMARY KEY(id),
                CONSTRAINT FK_5B7A58B653C674EE FOREIGN KEY (offer_id) REFERENCES offer (id) ON DELETE CASCADE,
                CONSTRAINT FK_5B7A58B655833D9C FOREIGN KEY (skill_id) REFERENCES skill (id) ON DELETE CASCADE
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE pfe_comment (
                id INT AUTO_INCREMENT NOT NULL,
                author_id INT NOT NULL,
                pfe_subject_id INT DEFAULT NULL,
                deliverable_id INT DEFAULT NULL,
                content LONGTEXT NOT NULL,
                created_at DATETIME NOT NULL,
                INDEX IDX_5A8A7C62F675F31B (author_id),
                INDEX IDX_5A8A7C622FC1490A (pfe_subject_id),
                INDEX IDX_5A8A7C62C3B6A1E3 (deliverable_id),
                PRIMARY KEY(id),
                CONSTRAINT FK_5A8A7C62F675F31B FOREIGN KEY (author_id) REFERENCES user (id),
                CONSTRAINT FK_5A8A7C622FC1490A FOREIGN KEY (pfe_subject_id) REFERENCES pfe_subject (id) ON DELETE CASCADE,
                CONSTRAINT FK_5A8A7C62C3B6A1E3 FOREIGN KEY (deliverable_id) REFERENCES deliverable (id) ON DELETE CASCADE,
                CONSTRAINT chk_pfe_comment_one_target CHECK ((pfe_subject_id IS NULL) <> (deliverable_id IS NULL))
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE journal_entry (
                id INT AUTO_INCREMENT NOT NULL,
                pfe_subject_id INT NOT NULL,
                actor_id INT DEFAULT NULL,
                event_name VARCHAR(100) NOT NULL,
                details VARCHAR(500) DEFAULT NULL,
                created_at DATETIME NOT NULL,
                INDEX IDX_6A8F5A1C2FC1490A (pfe_subject_id),
                INDEX IDX_6A8F5A1C9D32F035 (actor_id),
                PRIMARY KEY(id),
                CONSTRAINT FK_6A8F5A1C2FC1490A FOREIGN KEY (pfe_subject_id) REFERENCES pfe_subject (id) ON DELETE CASCADE,
                CONSTRAINT FK_6A8F5A1C9D32F035 FOREIGN KEY (actor_id) REFERENCES user (id) ON DELETE SET NULL
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE audit_log (
                id INT AUTO_INCREMENT NOT NULL,
                actor_id INT DEFAULT NULL,
                target_type VARCHAR(100) NOT NULL,
                target_id VARCHAR(100) NOT NULL,
                action VARCHAR(30) NOT NULL,
                created_at DATETIME NOT NULL,
                INDEX IDX_2D0A9FE69D32F035 (actor_id),
                INDEX idx_audit_target_time (target_type, target_id, created_at),
                PRIMARY KEY(id),
                CONSTRAINT FK_2D0A9FE69D32F035 FOREIGN KEY (actor_id) REFERENCES user (id) ON DELETE SET NULL
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);

        foreach ($skills as $name) {
            $this->addSql('INSERT IGNORE INTO skill (name) VALUES (?)', [$name]);
        }
        foreach ($offerSkills as $offerId => $keys) {
            foreach (array_keys($keys) as $key) {
                $this->addSql(
                    'INSERT IGNORE INTO offer_skill (offer_id, skill_id) SELECT ?, id FROM skill WHERE LOWER(name) = LOWER(?)',
                    [$offerId, $skills[$key]],
                );
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE audit_log');
        $this->addSql('DROP TABLE journal_entry');
        $this->addSql('DROP TABLE pfe_comment');
        $this->addSql('DROP TABLE offer_skill');
        $this->addSql('DROP TABLE student_skill');
        $this->addSql('DROP TABLE skill');
    }
}
