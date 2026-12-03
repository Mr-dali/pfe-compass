<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261203210418 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Normalize milestone and deliverable states and add evaluation metadata';
    }

    public function up(Schema $schema): void
    {
        $allowedMilestoneStatuses = ['Pending', 'In Progress', 'Submitted', 'Completed', 'Rejected'];
        foreach ($this->connection->fetchFirstColumn('SELECT DISTINCT status FROM milestone') as $status) {
            $this->abortIf(
                !in_array($status, $allowedMilestoneStatuses, true),
                sprintf('Unknown legacy milestone status "%s"; map it before migrating.', $status),
            );
        }

        $allowedMilestoneTypes = ['Literature Review', 'Design', 'Implementation', 'Testing', 'Report', 'Defense'];
        foreach ($this->connection->fetchFirstColumn('SELECT DISTINCT type FROM milestone') as $type) {
            $this->abortIf(
                !in_array($type, $allowedMilestoneTypes, true),
                sprintf('Unknown legacy milestone type "%s"; map it before migrating.', $type),
            );
        }

        $allowedDeliverableStatuses = ['Submitted', 'Approved', 'Rejected', 'Under Review'];
        foreach ($this->connection->fetchFirstColumn('SELECT DISTINCT status FROM deliverable') as $status) {
            $this->abortIf(
                !in_array($status, $allowedDeliverableStatuses, true),
                sprintf('Unknown legacy deliverable status "%s"; map it before migrating.', $status),
            );
        }

        $this->addSql(<<<'SQL'
            UPDATE milestone
            SET status = CASE status
                WHEN 'Pending' THEN 'PLANNED'
                WHEN 'In Progress' THEN 'OPEN'
                WHEN 'Submitted' THEN 'SUBMITTED'
                WHEN 'Completed' THEN 'VALIDATED'
                WHEN 'Rejected' THEN 'REVISION_REQUESTED'
                ELSE status
            END
        SQL);
        $this->addSql(<<<'SQL'
            UPDATE milestone
            SET type = CASE type
                WHEN 'Literature Review' THEN 'Literature Review'
                WHEN 'Design' THEN 'Design'
                WHEN 'Implementation' THEN 'Implementation'
                WHEN 'Testing' THEN 'Implementation'
                WHEN 'Report' THEN 'Final Report'
                WHEN 'Defense' THEN 'Final Report'
                ELSE type
            END
        SQL);
        $this->addSql(<<<'SQL'
            UPDATE deliverable
            SET status = CASE status
                WHEN 'Submitted' THEN 'SUBMITTED'
                WHEN 'Approved' THEN 'VALIDATED'
                WHEN 'Rejected' THEN 'REVISION_REQUESTED'
                WHEN 'Under Review' THEN 'SUBMITTED'
                ELSE status
            END
        SQL);

        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, milestone_id, version FROM deliverable ORDER BY milestone_id, version, submitted_at, id',
        );
        $maxVersions = [];
        foreach ($rows as $row) {
            $milestoneId = (int) $row['milestone_id'];
            $maxVersions[$milestoneId] = max($maxVersions[$milestoneId] ?? 0, (int) $row['version']);
        }

        $seenVersions = [];
        foreach ($rows as $row) {
            $milestoneId = (int) $row['milestone_id'];
            $version = (int) $row['version'];
            if (isset($seenVersions[$milestoneId][$version])) {
                $version = ++$maxVersions[$milestoneId];
                $this->addSql('UPDATE deliverable SET version = ? WHERE id = ?', [$version, (int) $row['id']]);
            }
            $seenVersions[$milestoneId][$version] = true;
        }

        $this->addSql(<<<'SQL'
            ALTER TABLE
              deliverable
            ADD
              evaluator_id INT DEFAULT NULL,
            CHANGE
              file_name file_name VARCHAR(255) NOT NULL,
            CHANGE
              status status VARCHAR(20) NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              deliverable
            ADD
              CONSTRAINT FK_A17DA44143575BE2 FOREIGN KEY (evaluator_id) REFERENCES user (id)
        SQL);
        $this->addSql('CREATE UNIQUE INDEX uniq_deliverable_milestone_version ON deliverable (milestone_id, version)');
        $this->addSql('CREATE INDEX IDX_A17DA44143575BE2 ON deliverable (evaluator_id)');
        $this->addSql('ALTER TABLE milestone CHANGE status status VARCHAR(20) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            UPDATE milestone
            SET status = CASE status
                WHEN 'PLANNED' THEN 'Pending'
                WHEN 'OPEN' THEN 'In Progress'
                WHEN 'OVERDUE' THEN 'In Progress'
                WHEN 'SUBMITTED' THEN 'Submitted'
                WHEN 'VALIDATED' THEN 'Completed'
                WHEN 'REVISION_REQUESTED' THEN 'Rejected'
                ELSE 'Pending'
            END
        SQL);
        $this->addSql(<<<'SQL'
            UPDATE milestone
            SET type = CASE type
                WHEN 'Final Report' THEN 'Report'
                ELSE type
            END
        SQL);
        $this->addSql(<<<'SQL'
            UPDATE deliverable
            SET status = CASE status
                WHEN 'SUBMITTED' THEN 'Submitted'
                WHEN 'VALIDATED' THEN 'Approved'
                WHEN 'REVISION_REQUESTED' THEN 'Rejected'
                ELSE 'Submitted'
            END
        SQL);

        $this->addSql('ALTER TABLE deliverable DROP FOREIGN KEY FK_A17DA44143575BE2');
        $this->addSql('DROP INDEX uniq_deliverable_milestone_version ON deliverable');
        $this->addSql('DROP INDEX IDX_A17DA44143575BE2 ON deliverable');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              deliverable
            DROP
              evaluator_id,
            CHANGE
              file_name file_name VARCHAR(100) NOT NULL,
            CHANGE
              status status VARCHAR(20) DEFAULT 'Submitted' NOT NULL
        SQL);
        $this->addSql('ALTER TABLE milestone CHANGE status status VARCHAR(20) DEFAULT \'Pending\' NOT NULL');
    }
}
