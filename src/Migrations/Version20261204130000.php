<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add typed defense jury assignments and configurable risk history.';
    }

    public function up(Schema $schema): void
    {
        $legacyMembers = $this->connection->fetchAllAssociative(<<<'SQL'
            SELECT j.defense_entity_id, j.user_id, u.type, p.student_id,
                p.academic_supervisor_id, p.company_supervisor_id
            FROM defense_jury j
            INNER JOIN user u ON u.id = j.user_id
            INNER JOIN defense d ON d.id = j.defense_entity_id
            INNER JOIN pfe_subject p ON p.id = d.pfe_subject_id
            ORDER BY j.defense_entity_id, j.user_id
        SQL);

        $rolesByDefense = [];
        $unmapped = [];
        foreach ($legacyMembers as $member) {
            $defenseId = (int) $member['defense_entity_id'];
            $userId = (int) $member['user_id'];
            $role = match ($member['type']) {
                'academic' => $userId === (int) $member['academic_supervisor_id'] ? 'academic_supervisor' : 'unmapped',
                'company' => $userId === (int) $member['company_supervisor_id'] ? 'company_supervisor' : 'unmapped',
                'student' => $userId === (int) $member['student_id'] ? null : 'unmapped',
                default => 'unmapped',
            };
            if ($role === 'unmapped') {
                $unmapped[] = sprintf('defense %d / user %d (type %s)', $defenseId, $userId, $member['type']);
                continue;
            }
            if ($role === null) {
                continue;
            }
            if (isset($rolesByDefense[$defenseId][$role])) {
                $unmapped[] = sprintf('defense %d has multiple members for role %s', $defenseId, $role);
                continue;
            }
            $rolesByDefense[$defenseId][$role] = true;
        }

        $this->abortIf(
            $unmapped !== [],
            'Cannot safely infer roles for legacy defense_jury records: ' . implode('; ', $unmapped)
                . '. Review and explicitly map each listed membership before rerunning; no legacy rows are removed.',
        );

        $this->addSql(<<<'SQL'
            CREATE TABLE defense_jury_assignment (
                id INT AUTO_INCREMENT NOT NULL,
                defense_id INT NOT NULL,
                user_id INT NOT NULL,
                role VARCHAR(32) NOT NULL,
                UNIQUE INDEX uniq_jury_defense_role (defense_id, role),
                UNIQUE INDEX uniq_jury_defense_user (defense_id, user_id),
                INDEX IDX_E049D853FB0C2DCF (defense_id),
                INDEX IDX_E049D853A76ED395 (user_id),
                PRIMARY KEY(id),
                CONSTRAINT FK_E049D853FB0C2DCF FOREIGN KEY (defense_id) REFERENCES defense (id) ON DELETE CASCADE,
                CONSTRAINT FK_E049D853A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            INSERT INTO defense_jury_assignment (defense_id, user_id, role)
            SELECT j.defense_entity_id, j.user_id,
                CASE u.type
                    WHEN 'academic' THEN 'academic_supervisor'
                    WHEN 'company' THEN 'company_supervisor'
                END
            FROM defense_jury j
            INNER JOIN user u ON u.id = j.user_id
            INNER JOIN defense d ON d.id = j.defense_entity_id
            INNER JOIN pfe_subject p ON p.id = d.pfe_subject_id
            WHERE (u.type = 'academic' AND u.id = p.academic_supervisor_id)
               OR (u.type = 'company' AND u.id = p.company_supervisor_id)
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE risk_rule (
                id INT AUTO_INCREMENT NOT NULL,
                code VARCHAR(40) NOT NULL,
                label VARCHAR(120) NOT NULL,
                weight SMALLINT NOT NULL,
                description LONGTEXT NOT NULL,
                enabled TINYINT(1) DEFAULT 1 NOT NULL,
                UNIQUE INDEX UNIQ_95945A8877153098 (code),
                PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            INSERT INTO risk_rule (code, label, weight, description, enabled) VALUES
            ('milestone_delays', 'Retards de jalons', 30, 'Plusieurs jalons sont en retard par rapport à leurs dates d’échéance.', 1),
            ('inactivity', 'Périodes d’inactivité', 25, 'L’étudiant n’a pas soumis de livrables récemment.', 1),
            ('rejected_milestones', 'Jalons rejetés', 20, 'Plusieurs jalons ont été rejetés par les encadrants.', 1),
            ('deliverable_gaps', 'Livrables manquants', 15, 'Certains jalons n’ont pas de livrables associés.', 1),
            ('unanswered_comments', 'Commentaires non traités', 10, 'Des demandes de correction restent sans nouveau dépôt.', 1)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE risk_snapshot (
                id INT AUTO_INCREMENT NOT NULL,
                student_id INT NOT NULL,
                pfe_subject_id INT DEFAULT NULL,
                risk_score_id INT NOT NULL,
                score SMALLINT NOT NULL,
                risk_level VARCHAR(20) NOT NULL,
                risk_factors JSON NOT NULL,
                calculated_at DATETIME NOT NULL,
                INDEX idx_risk_snapshot_student_time (student_id, calculated_at),
                INDEX IDX_CA64565ACB944F1A (student_id),
                INDEX IDX_CA64565A2FC1490A (pfe_subject_id),
                INDEX IDX_CA64565AF4C2493E (risk_score_id),
                PRIMARY KEY(id),
                CONSTRAINT FK_CA64565ACB944F1A FOREIGN KEY (student_id) REFERENCES student (id),
                CONSTRAINT FK_CA64565A2FC1490A FOREIGN KEY (pfe_subject_id) REFERENCES pfe_subject (id) ON DELETE SET NULL,
                CONSTRAINT FK_CA64565AF4C2493E FOREIGN KEY (risk_score_id) REFERENCES risk_score (id)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            INSERT INTO risk_snapshot
                (student_id, pfe_subject_id, risk_score_id, score, risk_level, risk_factors, calculated_at)
            SELECT student_id, pfe_subject_id, id, score, risk_level, COALESCE(risk_factors, JSON_ARRAY()), last_calculated_at
            FROM risk_score
        SQL);
    }

    public function down(Schema $schema): void
    {
        $changedJuryMappings = (int) $this->connection->fetchOne(<<<'SQL'
            SELECT COUNT(*)
            FROM defense_jury_assignment a
            INNER JOIN defense d ON d.id = a.defense_id
            INNER JOIN pfe_subject p ON p.id = d.pfe_subject_id
            INNER JOIN user u ON u.id = a.user_id
            WHERE NOT (
                (a.role = 'academic_supervisor' AND u.type = 'academic' AND u.id = p.academic_supervisor_id)
                OR (a.role = 'company_supervisor' AND u.type = 'company' AND u.id = p.company_supervisor_id)
            )
            OR NOT EXISTS (
                SELECT 1 FROM defense_jury j
                WHERE j.defense_entity_id = a.defense_id AND j.user_id = a.user_id
            )
        SQL);
        $missingJuryMappings = (int) $this->connection->fetchOne(<<<'SQL'
            SELECT COUNT(*)
            FROM defense_jury j
            INNER JOIN user u ON u.id = j.user_id
            INNER JOIN defense d ON d.id = j.defense_entity_id
            INNER JOIN pfe_subject p ON p.id = d.pfe_subject_id
            WHERE ((u.type = 'academic' AND u.id = p.academic_supervisor_id)
                OR (u.type = 'company' AND u.id = p.company_supervisor_id))
              AND NOT EXISTS (
                SELECT 1 FROM defense_jury_assignment a
                WHERE a.defense_id = j.defense_entity_id AND a.user_id = j.user_id
            )
        SQL);
        $this->abortIf(
            $changedJuryMappings + $missingJuryMappings > 0,
            'Cannot roll back: jury assignments changed since migration.',
        );
        $snapshots = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM risk_snapshot');
        $this->abortIf($snapshots > 0, 'Cannot roll back: risk history snapshots would be lost.');
        $nonDefaultRules = (int) $this->connection->fetchOne(<<<'SQL'
            SELECT COUNT(*) FROM risk_rule
            WHERE NOT (
                (code = 'milestone_delays' AND weight = 30 AND enabled = 1)
                OR (code = 'inactivity' AND weight = 25 AND enabled = 1)
                OR (code = 'rejected_milestones' AND weight = 20 AND enabled = 1)
                OR (code = 'deliverable_gaps' AND weight = 15 AND enabled = 1)
                OR (code = 'unanswered_comments' AND weight = 10 AND enabled = 1)
            )
        SQL);
        $this->abortIf(
            $nonDefaultRules > 0 || (int) $this->connection->fetchOne('SELECT COUNT(*) FROM risk_rule') !== 5,
            'Cannot roll back: risk rule configuration changed since migration.',
        );

        $this->addSql('DROP TABLE risk_snapshot');
        $this->addSql('DROP TABLE risk_rule');
        $this->addSql('DROP TABLE defense_jury_assignment');
    }
}
