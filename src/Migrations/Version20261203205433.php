<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261203205433 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql("UPDATE convention SET workflow_place = 'company_approved' WHERE workflow_place = 'company_validated'");
        $this->addSql("UPDATE convention SET workflow_place = 'academic_approved' WHERE workflow_place = 'academic_validated'");
        $this->addSql("UPDATE convention SET workflow_place = 'validated' WHERE workflow_place IN ('admin_validated', 'signed')");
        $this->addSql("UPDATE convention SET workflow_place = 'draft' WHERE workflow_place = 'rejected'");
        $this->addSql('CREATE TABLE agreement_validation (id INT AUTO_INCREMENT NOT NULL, transition VARCHAR(50) NOT NULL, from_place VARCHAR(50) NOT NULL, to_place VARCHAR(50) NOT NULL, comment LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, convention_id INT NOT NULL, actor_id INT NOT NULL, INDEX IDX_179CF54DA2ACEBCC (convention_id), INDEX IDX_179CF54D10DAF24A (actor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE agreement_validation ADD CONSTRAINT FK_179CF54DA2ACEBCC FOREIGN KEY (convention_id) REFERENCES convention (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE agreement_validation ADD CONSTRAINT FK_179CF54D10DAF24A FOREIGN KEY (actor_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE convention ADD internship_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE convention ADD CONSTRAINT FK_8556657E7A4A70BE FOREIGN KEY (internship_id) REFERENCES internship (id) ON DELETE SET NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8556657E7A4A70BE ON convention (internship_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE agreement_validation DROP FOREIGN KEY FK_179CF54DA2ACEBCC');
        $this->addSql('ALTER TABLE agreement_validation DROP FOREIGN KEY FK_179CF54D10DAF24A');
        $this->addSql('DROP TABLE agreement_validation');
        $this->addSql('ALTER TABLE convention DROP FOREIGN KEY FK_8556657E7A4A70BE');
        $this->addSql('DROP INDEX UNIQ_8556657E7A4A70BE ON convention');
        $this->addSql('ALTER TABLE convention DROP internship_id');
    }
}
