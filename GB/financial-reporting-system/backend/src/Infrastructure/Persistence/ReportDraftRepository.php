<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class ReportDraftRepository
{
    private $pdo;
    private $tableAvailability = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByAnalysisCaseId(int $analysisCaseId): ?array
    {
        if (!$this->hasTable('analysis_case_report_drafts')) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT id,
                    analysis_case_id,
                    report_title,
                    report_entity_name,
                    report_periods,
                    final_recommendation,
                    overall_conclusion,
                    positive_finding_1,
                    positive_finding_2,
                    positive_finding_3,
                    risk_finding_1,
                    risk_finding_2,
                    risk_finding_3,
                    validation_warnings,
                    analyst_commentary,
                    include_formulas_annex,
                    include_scenario_annex,
                    include_account_mapping_annex,
                    include_movement_summary_annex,
                    workflow_draft_generated,
                    workflow_reviewed,
                    workflow_management_adjusted,
                    workflow_approved,
                    created_at,
                    updated_at
             FROM analysis_case_report_drafts
             WHERE analysis_case_id = :analysis_case_id
             LIMIT 1'
        );
        $statement->execute(['analysis_case_id' => $analysisCaseId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsert(int $analysisCaseId, array $payload): array
    {
        $this->ensureReportDraftTable();
        $this->ensureAnalysisCaseExists($analysisCaseId);

        $existing = $this->findByAnalysisCaseId($analysisCaseId);

        if ($existing === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO analysis_case_report_drafts (
                    analysis_case_id, report_title, report_entity_name, report_periods,
                    final_recommendation, overall_conclusion, positive_finding_1,
                    positive_finding_2, positive_finding_3, risk_finding_1, risk_finding_2,
                    risk_finding_3, validation_warnings, analyst_commentary,
                    include_formulas_annex, include_scenario_annex,
                    include_account_mapping_annex, include_movement_summary_annex,
                    workflow_draft_generated, workflow_reviewed,
                    workflow_management_adjusted, workflow_approved
                 ) VALUES (
                    :analysis_case_id, :report_title, :report_entity_name, :report_periods,
                    :final_recommendation, :overall_conclusion, :positive_finding_1,
                    :positive_finding_2, :positive_finding_3, :risk_finding_1, :risk_finding_2,
                    :risk_finding_3, :validation_warnings, :analyst_commentary,
                    :include_formulas_annex, :include_scenario_annex,
                    :include_account_mapping_annex, :include_movement_summary_annex,
                    :workflow_draft_generated, :workflow_reviewed,
                    :workflow_management_adjusted, :workflow_approved
                 )'
            );
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE analysis_case_report_drafts
                 SET report_title = :report_title,
                     report_entity_name = :report_entity_name,
                     report_periods = :report_periods,
                     final_recommendation = :final_recommendation,
                     overall_conclusion = :overall_conclusion,
                     positive_finding_1 = :positive_finding_1,
                     positive_finding_2 = :positive_finding_2,
                     positive_finding_3 = :positive_finding_3,
                     risk_finding_1 = :risk_finding_1,
                     risk_finding_2 = :risk_finding_2,
                     risk_finding_3 = :risk_finding_3,
                     validation_warnings = :validation_warnings,
                     analyst_commentary = :analyst_commentary,
                     include_formulas_annex = :include_formulas_annex,
                     include_scenario_annex = :include_scenario_annex,
                     include_account_mapping_annex = :include_account_mapping_annex,
                     include_movement_summary_annex = :include_movement_summary_annex,
                     workflow_draft_generated = :workflow_draft_generated,
                     workflow_reviewed = :workflow_reviewed,
                     workflow_management_adjusted = :workflow_management_adjusted,
                     workflow_approved = :workflow_approved,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE analysis_case_id = :analysis_case_id'
            );
        }

        $statement->execute($payload + ['analysis_case_id' => $analysisCaseId]);

        return $this->findByAnalysisCaseId($analysisCaseId) ?? [];
    }

    private function ensureAnalysisCaseExists(int $analysisCaseId): void
    {
        $statement = $this->pdo->prepare(
            'SELECT id
             FROM analysis_cases
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $analysisCaseId]);

        if ($statement->fetchColumn() === false) {
            throw new \RuntimeException('The analysis case does not exist.');
        }
    }

    private function hasTable(string $tableName): bool
    {
        if (array_key_exists($tableName, $this->tableAvailability)) {
            return $this->tableAvailability[$tableName];
        }

        $statement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table_name'
        );
        $statement->execute(['table_name' => $tableName]);

        $this->tableAvailability[$tableName] = (int) $statement->fetchColumn() > 0;

        return $this->tableAvailability[$tableName];
    }

    private function ensureReportDraftTable(): void
    {
        if ($this->hasTable('analysis_case_report_drafts')) {
            return;
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS analysis_case_report_drafts (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                analysis_case_id BIGINT UNSIGNED NOT NULL,
                report_title VARCHAR(180) DEFAULT NULL,
                report_entity_name VARCHAR(180) DEFAULT NULL,
                report_periods VARCHAR(120) DEFAULT NULL,
                final_recommendation VARCHAR(40) NOT NULL DEFAULT \'monitor\',
                overall_conclusion TEXT DEFAULT NULL,
                positive_finding_1 VARCHAR(255) DEFAULT NULL,
                positive_finding_2 VARCHAR(255) DEFAULT NULL,
                positive_finding_3 VARCHAR(255) DEFAULT NULL,
                risk_finding_1 VARCHAR(255) DEFAULT NULL,
                risk_finding_2 VARCHAR(255) DEFAULT NULL,
                risk_finding_3 VARCHAR(255) DEFAULT NULL,
                validation_warnings TEXT DEFAULT NULL,
                analyst_commentary TEXT DEFAULT NULL,
                include_formulas_annex TINYINT(1) NOT NULL DEFAULT 1,
                include_scenario_annex TINYINT(1) NOT NULL DEFAULT 1,
                include_account_mapping_annex TINYINT(1) NOT NULL DEFAULT 0,
                include_movement_summary_annex TINYINT(1) NOT NULL DEFAULT 0,
                workflow_draft_generated TINYINT(1) NOT NULL DEFAULT 0,
                workflow_reviewed TINYINT(1) NOT NULL DEFAULT 0,
                workflow_management_adjusted TINYINT(1) NOT NULL DEFAULT 0,
                workflow_approved TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uk_analysis_case_report_drafts_case_id (analysis_case_id),
                CONSTRAINT fk_analysis_case_report_drafts_case
                    FOREIGN KEY (analysis_case_id) REFERENCES analysis_cases (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $this->tableAvailability['analysis_case_report_drafts'] = true;
    }
}
