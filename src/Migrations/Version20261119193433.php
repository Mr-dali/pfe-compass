<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261119193433 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE pfe_subject (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, subject_code VARCHAR(100) DEFAULT NULL, description LONGTEXT DEFAULT NULL, status VARCHAR(50) DEFAULT \'Proposed\' NOT NULL, start_date DATE DEFAULT NULL, end_date DATE DEFAULT NULL, defense_date DATE DEFAULT NULL, evaluation LONGTEXT DEFAULT NULL, grade VARCHAR(20) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, student_id INT NOT NULL, academic_supervisor_id INT DEFAULT NULL, company_supervisor_id INT DEFAULT NULL, company_id INT DEFAULT NULL, INDEX IDX_B50C53ADCB944F1A (student_id), INDEX IDX_B50C53AD9F71B6B5 (academic_supervisor_id), INDEX IDX_B50C53AD65CB8E22 (company_supervisor_id), INDEX IDX_B50C53AD979B1AD6 (company_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE pfe_subject ADD CONSTRAINT FK_B50C53ADCB944F1A FOREIGN KEY (student_id) REFERENCES student (id)');
        $this->addSql('ALTER TABLE pfe_subject ADD CONSTRAINT FK_B50C53AD9F71B6B5 FOREIGN KEY (academic_supervisor_id) REFERENCES academic_supervisor (id)');
        $this->addSql('ALTER TABLE pfe_subject ADD CONSTRAINT FK_B50C53AD65CB8E22 FOREIGN KEY (company_supervisor_id) REFERENCES company_supervisor (id)');
        $this->addSql('ALTER TABLE pfe_subject ADD CONSTRAINT FK_B50C53AD979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE pfe_subject DROP FOREIGN KEY FK_B50C53ADCB944F1A');
        $this->addSql('ALTER TABLE pfe_subject DROP FOREIGN KEY FK_B50C53AD9F71B6B5');
        $this->addSql('ALTER TABLE pfe_subject DROP FOREIGN KEY FK_B50C53AD65CB8E22');
        $this->addSql('ALTER TABLE pfe_subject DROP FOREIGN KEY FK_B50C53AD979B1AD6');
        $this->addSql('DROP TABLE pfe_subject');
    }
}
