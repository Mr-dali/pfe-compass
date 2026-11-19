<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261119200414 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE convention (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, content LONGTEXT NOT NULL, workflow_place VARCHAR(50) DEFAULT \'draft\' NOT NULL, company_comments LONGTEXT DEFAULT NULL, academic_comments LONGTEXT DEFAULT NULL, admin_comments LONGTEXT DEFAULT NULL, company_validated_at DATETIME DEFAULT NULL, academic_validated_at DATETIME DEFAULT NULL, admin_validated_at DATETIME DEFAULT NULL, signed_at DATETIME DEFAULT NULL, start_date DATE DEFAULT NULL, end_date DATE DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, student_id INT NOT NULL, company_id INT NOT NULL, academic_supervisor_id INT DEFAULT NULL, company_supervisor_id INT DEFAULT NULL, INDEX IDX_8556657ECB944F1A (student_id), INDEX IDX_8556657E979B1AD6 (company_id), INDEX IDX_8556657E9F71B6B5 (academic_supervisor_id), INDEX IDX_8556657E65CB8E22 (company_supervisor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE convention ADD CONSTRAINT FK_8556657ECB944F1A FOREIGN KEY (student_id) REFERENCES student (id)');
        $this->addSql('ALTER TABLE convention ADD CONSTRAINT FK_8556657E979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id)');
        $this->addSql('ALTER TABLE convention ADD CONSTRAINT FK_8556657E9F71B6B5 FOREIGN KEY (academic_supervisor_id) REFERENCES academic_supervisor (id)');
        $this->addSql('ALTER TABLE convention ADD CONSTRAINT FK_8556657E65CB8E22 FOREIGN KEY (company_supervisor_id) REFERENCES company_supervisor (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE convention DROP FOREIGN KEY FK_8556657ECB944F1A');
        $this->addSql('ALTER TABLE convention DROP FOREIGN KEY FK_8556657E979B1AD6');
        $this->addSql('ALTER TABLE convention DROP FOREIGN KEY FK_8556657E9F71B6B5');
        $this->addSql('ALTER TABLE convention DROP FOREIGN KEY FK_8556657E65CB8E22');
        $this->addSql('DROP TABLE convention');
    }
}
