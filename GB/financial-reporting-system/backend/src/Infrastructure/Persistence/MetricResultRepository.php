<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class MetricResultRepository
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
        if (!$this->hasTable('metric_results')) {
            return [];
        }

        $sql = 'SELECT id, analysis_case_id, scenario_id, reporting_period_id, metric_code, metric_name,
                       metric_group, value, unit, calculation_trace, benchmark_value, trend_direction,
                       source_scope, generated_at
                FROM metric_results
                WHERE analysis_case_id = :analysis_case_id';
        $params = ['analysis_case_id' => $analysisCaseId];

        if ($scenarioId !== null) {
            $sql .= ' AND scenario_id = :scenario_id';
            $params['scenario_id'] = $scenarioId;
        }

        $sql .= ' ORDER BY metric_group ASC, metric_code ASC';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    /**
     * @param array<int, array<string, mixed>> $metrics
     */
    public function replaceForScope(int $analysisCaseId, ?int $scenarioId, array $metrics): void
    {
        $this->ensureMetricResultsTable();

        $deleteSql = 'DELETE FROM metric_results WHERE analysis_case_id = :analysis_case_id';
        $deleteParams = ['analysis_case_id' => $analysisCaseId];

        if ($scenarioId !== null) {
            $deleteSql .= ' AND scenario_id = :scenario_id';
            $deleteParams['scenario_id'] = $scenarioId;
        } else {
            $deleteSql .= ' AND scenario_id IS NULL';
        }

        $this->pdo->beginTransaction();

        try {
            $delete = $this->pdo->prepare($deleteSql);
            $delete->execute($deleteParams);

            $insert = $this->pdo->prepare(
                'INSERT INTO metric_results (
                    analysis_case_id, scenario_id, reporting_period_id, metric_code, metric_name,
                    metric_group, value, unit, calculation_trace, benchmark_value, trend_direction,
                    source_scope
                 ) VALUES (
                    :analysis_case_id, :scenario_id, :reporting_period_id, :metric_code, :metric_name,
                    :metric_group, :value, :unit, :calculation_trace, :benchmark_value, :trend_direction,
                    :source_scope
                 )'
            );

            foreach ($metrics as $metric) {
                $insert->execute([
                    'analysis_case_id' => $analysisCaseId,
                    'scenario_id' => $scenarioId,
                    'reporting_period_id' => $metric['reporting_period_id'] ?? null,
                    'metric_code' => $metric['key'],
                    'metric_name' => $metric['label'],
                    'metric_group' => $metric['group'],
                    'value' => isset($metric['value']) && $metric['value'] !== null ? number_format((float) $metric['value'], 4, '.', '') : null,
                    'unit' => $metric['unit'] ?? null,
                    'calculation_trace' => $metric['formula'] ?? null,
                    'benchmark_value' => null,
                    'trend_direction' => null,
                    'source_scope' => $metric['source'] ?? 'hybrid',
                ]);
            }

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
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

    private function ensureMetricResultsTable(): void
    {
        if ($this->hasTable('metric_results')) {
            return;
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS metric_results (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                analysis_case_id BIGINT UNSIGNED NOT NULL,
                scenario_id BIGINT UNSIGNED DEFAULT NULL,
                reporting_period_id BIGINT UNSIGNED DEFAULT NULL,
                metric_code VARCHAR(60) NOT NULL,
                metric_name VARCHAR(160) NOT NULL,
                metric_group VARCHAR(80) NOT NULL,
                value DECIMAL(18,4) DEFAULT NULL,
                unit VARCHAR(20) DEFAULT NULL,
                calculation_trace TEXT DEFAULT NULL,
                benchmark_value DECIMAL(18,4) DEFAULT NULL,
                trend_direction VARCHAR(20) DEFAULT NULL,
                source_scope VARCHAR(40) NOT NULL DEFAULT \'hybrid\',
                generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_metric_results_case_scenario (analysis_case_id, scenario_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->tableAvailability['metric_results'] = true;
    }
}
