<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261119201949 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE deliverable (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, file_path VARCHAR(255) NOT NULL, file_name VARCHAR(100) NOT NULL, version INT NOT NULL, status VARCHAR(20) DEFAULT \'Submitted\' NOT NULL, evaluator_comments LONGTEXT DEFAULT NULL, score DOUBLE PRECISION DEFAULT NULL, submitted_at DATETIME NOT NULL, evaluated_at DATETIME DEFAULT NULL, milestone_id INT NOT NULL, INDEX IDX_A17DA4414B3E2EDA (milestone_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE milestone (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(100) NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, status VARCHAR(20) DEFAULT \'Pending\' NOT NULL, due_date DATE NOT NULL, completed_date DATE DEFAULT NULL, weight INT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, pfe_subject_id INT NOT NULL, INDEX IDX_4FAC83822FC1490A (pfe_subject_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE deliverable ADD CONSTRAINT FK_A17DA4414B3E2EDA FOREIGN KEY (milestone_id) REFERENCES milestone (id)');
        $this->addSql('ALTER TABLE milestone ADD CONSTRAINT FK_4FAC83822FC1490A FOREIGN KEY (pfe_subject_id) REFERENCES pfe_subject (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE deliverable DROP FOREIGN KEY FK_A17DA4414B3E2EDA');
        $this->addSql('ALTER TABLE milestone DROP FOREIGN KEY FK_4FAC83822FC1490A');
        $this->addSql('DROP TABLE deliverable');
        $this->addSql('DROP TABLE milestone');
    }
}
