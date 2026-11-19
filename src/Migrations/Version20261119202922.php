<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261119202922 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE risk_score (id INT AUTO_INCREMENT NOT NULL, score INT NOT NULL, risk_level VARCHAR(20) DEFAULT \'Low\' NOT NULL, risk_factors JSON DEFAULT NULL, last_calculated_at DATETIME NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, student_id INT NOT NULL, pfe_subject_id INT DEFAULT NULL, INDEX IDX_43FBFE2ECB944F1A (student_id), INDEX IDX_43FBFE2E2FC1490A (pfe_subject_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE risk_score ADD CONSTRAINT FK_43FBFE2ECB944F1A FOREIGN KEY (student_id) REFERENCES student (id)');
        $this->addSql('ALTER TABLE risk_score ADD CONSTRAINT FK_43FBFE2E2FC1490A FOREIGN KEY (pfe_subject_id) REFERENCES pfe_subject (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE risk_score DROP FOREIGN KEY FK_43FBFE2ECB944F1A');
        $this->addSql('ALTER TABLE risk_score DROP FOREIGN KEY FK_43FBFE2E2FC1490A');
        $this->addSql('DROP TABLE risk_score');
    }
}
