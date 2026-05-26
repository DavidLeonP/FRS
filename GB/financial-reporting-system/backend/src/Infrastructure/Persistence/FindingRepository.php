<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class FindingRepository
{
    private $pdo;
    private $tableAvailability = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByAnalysisCase(int $analysisCaseId, ?int $scenarioId = null): array
    {
        if (!$this->hasTable('findings')) {
            return [];
        }

        $sql = 'SELECT id, analysis_case_id, scenario_id, severity, financial_dimension, title,
                       evidence_summary, business_interpretation, status, system_recommendation,
                       analyst_override_text, override_reason, rule_id, generated_at
                FROM findings
                WHERE analysis_case_id = :analysis_case_id';
        $params = ['analysis_case_id' => $analysisCaseId];

        if ($scenarioId !== null) {
          $sql .= ' AND scenario_id = :scenario_id';
          $params['scenario_id'] = $scenarioId;
        }

        $sql .= ' ORDER BY generated_at DESC, id DESC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $findings = $statement->fetchAll();

        return array_map([$this, 'attachRecommendations'], $findings);
    }

    /**
     * @param array<int, array<string, mixed>> $findings
     */
    public function replaceForScope(int $analysisCaseId, ?int $scenarioId, array $findings): void
    {
        $this->ensureFindingsTables();

        $deleteSql = 'DELETE FROM findings WHERE analysis_case_id = :analysis_case_id';
        $deleteParams = ['analysis_case_id' => $analysisCaseId];

        if ($scenarioId !== null) {
            $deleteSql .= ' AND scenario_id = :scenario_id';
            $deleteParams['scenario_id'] = $scenarioId;
        } else {
            $deleteSql .= ' AND scenario_id IS NULL';
        }

        $this->pdo->beginTransaction();

        try {
            $deleteRecommendations = $this->pdo->prepare(
                'DELETE r FROM recommendations r
                 INNER JOIN findings f ON f.id = r.finding_id
                 WHERE f.analysis_case_id = :analysis_case_id' . ($scenarioId !== null ? ' AND f.scenario_id = :scenario_id' : ' AND f.scenario_id IS NULL')
            );
            $deleteRecommendations->execute($deleteParams);

            $delete = $this->pdo->prepare($deleteSql);
            $delete->execute($deleteParams);

            $insertFinding = $this->pdo->prepare(
                'INSERT INTO findings (
                    analysis_case_id, scenario_id, severity, financial_dimension, title,
                    evidence_summary, business_interpretation, status, system_recommendation,
                    analyst_override_text, override_reason, rule_id
                 ) VALUES (
                    :analysis_case_id, :scenario_id, :severity, :financial_dimension, :title,
                    :evidence_summary, :business_interpretation, :status, :system_recommendation,
                    NULL, NULL, :rule_id
                 )'
            );
            $insertRecommendation = $this->pdo->prepare(
                'INSERT INTO recommendations (
                    finding_id, owner_role, priority, recommended_action, monitoring_metric, due_horizon
                 ) VALUES (
                    :finding_id, :owner_role, :priority, :recommended_action, :monitoring_metric, :due_horizon
                 )'
            );

            foreach ($findings as $finding) {
                $insertFinding->execute([
                    'analysis_case_id' => $analysisCaseId,
                    'scenario_id' => $scenarioId,
                    'severity' => $finding['severity'],
                    'financial_dimension' => $finding['dimension'],
                    'title' => $finding['title'],
                    'evidence_summary' => $finding['evidence'],
                    'business_interpretation' => $finding['business_interpretation'],
                    'status' => 'generated',
                    'system_recommendation' => $finding['recommendation'],
                    'rule_id' => $finding['rule_id'],
                ]);

                $findingId = (int) $this->pdo->lastInsertId();
                $insertRecommendation->execute([
                    'finding_id' => $findingId,
                    'owner_role' => $this->ownerRoleForActionType((string) ($finding['action_type'] ?? 'monitoring')),
                    'priority' => $finding['severity'],
                    'recommended_action' => $finding['recommendation'],
                    'monitoring_metric' => $finding['metric_to_monitor'],
                    'due_horizon' => $this->dueHorizonForSeverity((string) $finding['severity']),
                ]);
            }

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $finding
     * @return array<string, mixed>
     */
    private function attachRecommendations(array $finding): array
    {
        if (!$this->hasTable('recommendations')) {
            $finding['recommendations'] = [];
            return $finding;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, finding_id, owner_role, priority, recommended_action, monitoring_metric, due_horizon
             FROM recommendations
             WHERE finding_id = :finding_id
             ORDER BY id ASC'
        );
        $statement->execute(['finding_id' => $finding['id']]);
        $finding['recommendations'] = $statement->fetchAll();

        return $finding;
    }

    private function ownerRoleForActionType(string $actionType): string
    {
        if ($actionType === 'financing') {
            return 'treasury';
        }

        if ($actionType === 'growth') {
            return 'manager';
        }

        if ($actionType === 'operating') {
            return 'analyst';
        }

        return 'manager';
    }

    private function dueHorizonForSeverity(string $severity): string
    {
        if ($severity === 'critical') {
            return 'immediate';
        }

        if ($severity === 'high') {
            return 'short-term';
        }

        if ($severity === 'medium') {
            return 'medium-term';
        }

        return 'monitor';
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

    private function ensureFindingsTables(): void
    {
        if (!$this->hasTable('findings')) {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS findings (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    analysis_case_id BIGINT UNSIGNED NOT NULL,
                    scenario_id BIGINT UNSIGNED DEFAULT NULL,
                    severity VARCHAR(20) NOT NULL,
                    financial_dimension VARCHAR(80) NOT NULL,
                    title VARCHAR(255) NOT NULL,
                    evidence_summary TEXT DEFAULT NULL,
                    business_interpretation TEXT DEFAULT NULL,
                    status VARCHAR(30) NOT NULL DEFAULT \'generated\',
                    system_recommendation TEXT DEFAULT NULL,
                    analyst_override_text TEXT DEFAULT NULL,
                    override_reason TEXT DEFAULT NULL,
                    rule_id VARCHAR(80) DEFAULT NULL,
                    generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_findings_case_scenario (analysis_case_id, scenario_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $this->tableAvailability['findings'] = true;
        }

        if (!$this->hasTable('recommendations')) {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS recommendations (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    finding_id BIGINT UNSIGNED NOT NULL,
                    owner_role VARCHAR(80) DEFAULT NULL,
                    priority VARCHAR(20) DEFAULT NULL,
                    recommended_action TEXT NOT NULL,
                    monitoring_metric VARCHAR(120) DEFAULT NULL,
                    due_horizon VARCHAR(40) DEFAULT NULL,
                    PRIMARY KEY (id),
                    KEY idx_recommendations_finding_id (finding_id),
                    CONSTRAINT fk_recommendation_finding
                        FOREIGN KEY (finding_id) REFERENCES findings (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $this->tableAvailability['recommendations'] = true;
        }
    }
}
