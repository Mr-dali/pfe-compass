<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Align existing defense states with the publication workflow.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE defense SET status = 'PLANNED' WHERE status = 'Scheduled'");
        $this->addSql("UPDATE defense SET status = 'PUBLISHED' WHERE status = 'Confirmed'");
        $this->addSql("UPDATE defense SET status = 'COMPLETED' WHERE status = 'Completed'");
        $this->addSql("UPDATE defense SET status = 'CANCELLED' WHERE status = 'Cancelled'");
        $this->addSql("ALTER TABLE defense ALTER status SET DEFAULT 'PLANNED'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE defense SET status = 'Scheduled' WHERE status = 'PLANNED'");
        $this->addSql("UPDATE defense SET status = 'Confirmed' WHERE status = 'PUBLISHED'");
        $this->addSql("UPDATE defense SET status = 'Scheduled' WHERE status = 'RESCHEDULED'");
        $this->addSql("UPDATE defense SET status = 'Completed' WHERE status = 'COMPLETED'");
        $this->addSql("UPDATE defense SET status = 'Cancelled' WHERE status = 'CANCELLED'");
        $this->addSql("ALTER TABLE defense ALTER status SET DEFAULT 'Scheduled'");
    }
}
