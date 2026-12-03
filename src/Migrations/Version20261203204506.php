<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261203204506 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql("UPDATE offer SET status = 'Published' WHERE status = 'Open'");
        $this->addSql("UPDATE offer SET status = 'Closed' WHERE status = 'Filled'");
        $this->addSql("UPDATE application SET status = 'Submitted' WHERE status = 'Pending'");
        $this->addSql('CREATE TABLE academic_period (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL, is_current TINYINT DEFAULT 0 NOT NULL, UNIQUE INDEX UNIQ_2E42609C5E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE internship (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(40) NOT NULL, created_at DATETIME NOT NULL, student_id INT NOT NULL, offer_id INT NOT NULL, academic_period_id INT NOT NULL, application_id INT NOT NULL, UNIQUE INDEX UNIQ_10D1B00C3E030ACD (application_id), UNIQUE INDEX uniq_internship_student_period (student_id, academic_period_id), INDEX IDX_10D1B00CCB944F1A (student_id), INDEX IDX_10D1B00C53C674EE (offer_id), INDEX IDX_10D1B00C6F67CF91 (academic_period_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE internship ADD CONSTRAINT FK_10D1B00CCB944F1A FOREIGN KEY (student_id) REFERENCES student (id)');
        $this->addSql('ALTER TABLE internship ADD CONSTRAINT FK_10D1B00C53C674EE FOREIGN KEY (offer_id) REFERENCES offer (id)');
        $this->addSql('ALTER TABLE internship ADD CONSTRAINT FK_10D1B00C6F67CF91 FOREIGN KEY (academic_period_id) REFERENCES academic_period (id)');
        $this->addSql('ALTER TABLE internship ADD CONSTRAINT FK_10D1B00C3E030ACD FOREIGN KEY (application_id) REFERENCES application (id)');
        $this->addSql('ALTER TABLE application CHANGE status status VARCHAR(50) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_application_student_offer ON application (student_id, offer_id)');
        $this->addSql('ALTER TABLE offer ADD deleted_at DATETIME DEFAULT NULL, CHANGE status status VARCHAR(50) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql("UPDATE offer SET status = 'Open' WHERE status IN ('Published', 'Draft')");
        $this->addSql("UPDATE offer SET status = 'Filled' WHERE status = 'Archived'");
        $this->addSql("UPDATE application SET status = 'Pending' WHERE status IN ('Submitted', 'Withdrawn')");
        $this->addSql('ALTER TABLE internship DROP FOREIGN KEY FK_10D1B00CCB944F1A');
        $this->addSql('ALTER TABLE internship DROP FOREIGN KEY FK_10D1B00C53C674EE');
        $this->addSql('ALTER TABLE internship DROP FOREIGN KEY FK_10D1B00C6F67CF91');
        $this->addSql('ALTER TABLE internship DROP FOREIGN KEY FK_10D1B00C3E030ACD');
        $this->addSql('DROP TABLE academic_period');
        $this->addSql('DROP TABLE internship');
        $this->addSql('DROP INDEX uniq_application_student_offer ON application');
        $this->addSql('ALTER TABLE application CHANGE status status VARCHAR(50) DEFAULT \'Pending\' NOT NULL');
        $this->addSql('ALTER TABLE offer DROP deleted_at, CHANGE status status VARCHAR(50) DEFAULT \'Open\' NOT NULL');
    }
}
