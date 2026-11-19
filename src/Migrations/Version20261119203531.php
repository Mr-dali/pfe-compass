<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261119203531 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE defense (id INT AUTO_INCREMENT NOT NULL, defense_date DATETIME NOT NULL, status VARCHAR(20) DEFAULT \'Scheduled\' NOT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, pfe_subject_id INT NOT NULL, defense_room_id INT NOT NULL, INDEX IDX_DBA5F5752FC1490A (pfe_subject_id), INDEX IDX_DBA5F575455DD571 (defense_room_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE defense_jury (defense_entity_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_73E5CA424BD1AA1E (defense_entity_id), INDEX IDX_73E5CA42A76ED395 (user_id), PRIMARY KEY (defense_entity_id, user_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE defense_availability (id INT AUTO_INCREMENT NOT NULL, date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, user_id INT NOT NULL, INDEX IDX_39C2F431A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE defense_room (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, capacity INT NOT NULL, building VARCHAR(100) DEFAULT NULL, description VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE defense ADD CONSTRAINT FK_DBA5F5752FC1490A FOREIGN KEY (pfe_subject_id) REFERENCES pfe_subject (id)');
        $this->addSql('ALTER TABLE defense ADD CONSTRAINT FK_DBA5F575455DD571 FOREIGN KEY (defense_room_id) REFERENCES defense_room (id)');
        $this->addSql('ALTER TABLE defense_jury ADD CONSTRAINT FK_73E5CA424BD1AA1E FOREIGN KEY (defense_entity_id) REFERENCES defense (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE defense_jury ADD CONSTRAINT FK_73E5CA42A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE defense_availability ADD CONSTRAINT FK_39C2F431A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE defense DROP FOREIGN KEY FK_DBA5F5752FC1490A');
        $this->addSql('ALTER TABLE defense DROP FOREIGN KEY FK_DBA5F575455DD571');
        $this->addSql('ALTER TABLE defense_jury DROP FOREIGN KEY FK_73E5CA424BD1AA1E');
        $this->addSql('ALTER TABLE defense_jury DROP FOREIGN KEY FK_73E5CA42A76ED395');
        $this->addSql('ALTER TABLE defense_availability DROP FOREIGN KEY FK_39C2F431A76ED395');
        $this->addSql('DROP TABLE defense');
        $this->addSql('DROP TABLE defense_jury');
        $this->addSql('DROP TABLE defense_availability');
        $this->addSql('DROP TABLE defense_room');
    }
}
