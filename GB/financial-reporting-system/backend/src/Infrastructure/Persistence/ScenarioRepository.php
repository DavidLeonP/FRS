<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class ScenarioRepository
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
    public function listByAnalysisCase(int $analysisCaseId): array
    {
        $this->ensureScenarioTables();
        $this->ensureBaselineScenario($analysisCaseId);

        $statement = $this->pdo->prepare(
            'SELECT id, analysis_case_id, name, scenario_type, time_horizon_months,
                    parent_scenario_id, is_baseline, created_by, created_at
             FROM scenarios
             WHERE analysis_case_id = :analysis_case_id
             ORDER BY is_baseline DESC, id ASC'
        );
        $statement->execute(['analysis_case_id' => $analysisCaseId]);

        return $statement->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $scenarioId): ?array
    {
        if (!$this->hasTable('scenarios')) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, analysis_case_id, name, scenario_type, time_horizon_months,
                    parent_scenario_id, is_baseline, created_by, created_at
             FROM scenarios
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $scenarioId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function create(int $analysisCaseId, array $payload): array
    {
        $this->ensureScenarioTables();
        $this->ensureAnalysisCaseExists($analysisCaseId);
        $this->ensureBaselineScenario($analysisCaseId);

        $statement = $this->pdo->prepare(
            'INSERT INTO scenarios (
                analysis_case_id, name, scenario_type, time_horizon_months,
                parent_scenario_id, is_baseline, created_by
             ) VALUES (
                :analysis_case_id, :name, :scenario_type, :time_horizon_months,
                :parent_scenario_id, :is_baseline, :created_by
             )'
        );
        $statement->execute([
            'analysis_case_id' => $analysisCaseId,
            'name' => $payload['name'],
            'scenario_type' => $payload['scenario_type'],
            'time_horizon_months' => $payload['time_horizon_months'],
            'parent_scenario_id' => $payload['parent_scenario_id'],
            'is_baseline' => $payload['is_baseline'],
            'created_by' => $payload['created_by'],
        ]);

        $scenarioId = (int) $this->pdo->lastInsertId();

        if (!empty($payload['clone_from_scenario_id'])) {
            $this->cloneAssumptions((int) $payload['clone_from_scenario_id'], $scenarioId);
        } else {
            $this->seedAssumptionsFromLegacyCase($analysisCaseId, $scenarioId, (string) $payload['scenario_type']);
        }

        return $this->find($scenarioId) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function ensureBaselineScenario(int $analysisCaseId): array
    {
        $this->ensureScenarioTables();
        $this->ensureAnalysisCaseExists($analysisCaseId);

        $statement = $this->pdo->prepare(
            'SELECT id, analysis_case_id, name, scenario_type, time_horizon_months,
                    parent_scenario_id, is_baseline, created_by, created_at
             FROM scenarios
             WHERE analysis_case_id = :analysis_case_id
             ORDER BY is_baseline DESC, id ASC
             LIMIT 1'
        );
        $statement->execute(['analysis_case_id' => $analysisCaseId]);
        $existing = $statement->fetch();

        if ($existing !== false) {
            return $existing;
        }

        $months = 12;

        if ($this->hasTable('analysis_case_profiles')) {
            $profileStatement = $this->pdo->prepare(
                'SELECT horizon_months
                 FROM analysis_case_profiles
                 WHERE analysis_case_id = :analysis_case_id
                 LIMIT 1'
            );
            $profileStatement->execute(['analysis_case_id' => $analysisCaseId]);
            $horizonMonths = $profileStatement->fetchColumn();

            if ($horizonMonths !== false && (int) $horizonMonths > 0) {
                $months = (int) $horizonMonths;
            }
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO scenarios (
                analysis_case_id, name, scenario_type, time_horizon_months,
                parent_scenario_id, is_baseline, created_by
             ) VALUES (
                :analysis_case_id, :name, :scenario_type, :time_horizon_months,
                NULL, 1, :created_by
             )'
        );
        $insert->execute([
            'analysis_case_id' => $analysisCaseId,
            'name' => 'Base Scenario',
            'scenario_type' => 'base',
            'time_horizon_months' => $months,
            'created_by' => 'system',
        ]);

        $scenarioId = (int) $this->pdo->lastInsertId();
        $this->seedAssumptionsFromLegacyCase($analysisCaseId, $scenarioId, 'base');

        return $this->find($scenarioId) ?? [];
    }

    public function ensureScenarioAssumptionsTable(): void
    {
        $this->ensureScenarioTables();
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

    private function cloneAssumptions(int $sourceScenarioId, int $targetScenarioId): void
    {
        if (!$this->hasTable('scenario_assumptions')) {
            return;
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO scenario_assumptions (
                scenario_id, forecast_horizon, base_sales, growth_rate, variable_cost_rate,
                fixed_costs, collection_days, payment_days, inventory_days, capex_plan,
                debt_amount, interest_rate, debt_term_months, tax_rate, dividend_policy,
                minimum_cash_threshold, discount_rate, sales_notes, financing_notes,
                benchmark_notes, scenario_conservative, scenario_base, scenario_optimistic,
                seed_from_history
             )
             SELECT :target_scenario_id, forecast_horizon, base_sales, growth_rate, variable_cost_rate,
                    fixed_costs, collection_days, payment_days, inventory_days, capex_plan,
                    debt_amount, interest_rate, debt_term_months, tax_rate, dividend_policy,
                    minimum_cash_threshold, discount_rate, sales_notes, financing_notes,
                    benchmark_notes, scenario_conservative, scenario_base, scenario_optimistic,
                    seed_from_history
             FROM scenario_assumptions
             WHERE scenario_id = :source_scenario_id'
        );
        $statement->execute([
            'target_scenario_id' => $targetScenarioId,
            'source_scenario_id' => $sourceScenarioId,
        ]);
    }

    private function seedAssumptionsFromLegacyCase(int $analysisCaseId, int $scenarioId, string $scenarioType): void
    {
        $legacy = false;

        if ($this->hasTable('analysis_case_assumptions')) {
            $statement = $this->pdo->prepare(
                'SELECT forecast_horizon, base_sales, growth_rate, variable_cost_rate, fixed_costs,
                        collection_days, payment_days, inventory_days, capex_plan, debt_amount,
                        interest_rate, debt_term_months, tax_rate, dividend_policy,
                        minimum_cash_threshold, discount_rate, sales_notes, financing_notes,
                        benchmark_notes, scenario_conservative, scenario_base, scenario_optimistic,
                        seed_from_history
                 FROM analysis_case_assumptions
                 WHERE analysis_case_id = :analysis_case_id
                 LIMIT 1'
            );
            $statement->execute(['analysis_case_id' => $analysisCaseId]);
            $legacy = $statement->fetch();
        }

        if ($legacy === false) {
            $legacy = [
                'forecast_horizon' => '12-months',
                'base_sales' => '0.00',
                'growth_rate' => '0.00',
                'variable_cost_rate' => '0.00',
                'fixed_costs' => '0.00',
                'collection_days' => 30,
                'payment_days' => 30,
                'inventory_days' => 0,
                'capex_plan' => '0.00',
                'debt_amount' => '0.00',
                'interest_rate' => '0.00',
                'debt_term_months' => 0,
                'tax_rate' => '0.00',
                'dividend_policy' => '0.00',
                'minimum_cash_threshold' => '0.00',
                'discount_rate' => '0.00',
                'sales_notes' => null,
                'financing_notes' => null,
                'benchmark_notes' => null,
                'scenario_conservative' => 0,
                'scenario_base' => 0,
                'scenario_optimistic' => 0,
                'seed_from_history' => 0,
            ];
        }

        if ($scenarioType === 'base') {
            $legacy['scenario_base'] = 1;
            $legacy['scenario_conservative'] = 0;
            $legacy['scenario_optimistic'] = 0;
        } elseif ($scenarioType === 'conservative') {
            $legacy['scenario_base'] = 0;
            $legacy['scenario_conservative'] = 1;
            $legacy['scenario_optimistic'] = 0;
        } elseif ($scenarioType === 'optimistic') {
            $legacy['scenario_base'] = 0;
            $legacy['scenario_conservative'] = 0;
            $legacy['scenario_optimistic'] = 1;
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO scenario_assumptions (
                scenario_id, forecast_horizon, base_sales, growth_rate, variable_cost_rate,
                fixed_costs, collection_days, payment_days, inventory_days, capex_plan,
                debt_amount, interest_rate, debt_term_months, tax_rate, dividend_policy,
                minimum_cash_threshold, discount_rate, sales_notes, financing_notes,
                benchmark_notes, scenario_conservative, scenario_base, scenario_optimistic,
                seed_from_history
             ) VALUES (
                :scenario_id, :forecast_horizon, :base_sales, :growth_rate, :variable_cost_rate,
                :fixed_costs, :collection_days, :payment_days, :inventory_days, :capex_plan,
                :debt_amount, :interest_rate, :debt_term_months, :tax_rate, :dividend_policy,
                :minimum_cash_threshold, :discount_rate, :sales_notes, :financing_notes,
                :benchmark_notes, :scenario_conservative, :scenario_base, :scenario_optimistic,
                :seed_from_history
             )'
        );
        $insert->execute($legacy + ['scenario_id' => $scenarioId]);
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

    private function ensureScenarioTables(): void
    {
        if (!$this->hasTable('scenarios')) {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS scenarios (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    analysis_case_id BIGINT UNSIGNED NOT NULL,
                    name VARCHAR(120) NOT NULL,
                    scenario_type VARCHAR(30) NOT NULL DEFAULT \'custom\',
                    time_horizon_months INT NOT NULL DEFAULT 12,
                    parent_scenario_id BIGINT UNSIGNED DEFAULT NULL,
                    is_baseline TINYINT(1) NOT NULL DEFAULT 0,
                    created_by VARCHAR(100) NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_scenarios_analysis_case_id (analysis_case_id),
                    CONSTRAINT fk_scenario_case
                        FOREIGN KEY (analysis_case_id) REFERENCES analysis_cases (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $this->tableAvailability['scenarios'] = true;
        }

        if (!$this->hasTable('scenario_assumptions')) {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS scenario_assumptions (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    scenario_id BIGINT UNSIGNED NOT NULL,
                    forecast_horizon VARCHAR(20) NOT NULL DEFAULT \'12-months\',
                    base_sales DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    growth_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    variable_cost_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    fixed_costs DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    collection_days INT NOT NULL DEFAULT 30,
                    payment_days INT NOT NULL DEFAULT 30,
                    inventory_days INT NOT NULL DEFAULT 0,
                    capex_plan DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    debt_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    interest_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    debt_term_months INT NOT NULL DEFAULT 0,
                    tax_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    dividend_policy DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    minimum_cash_threshold DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    discount_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    sales_notes TEXT DEFAULT NULL,
                    financing_notes TEXT DEFAULT NULL,
                    benchmark_notes TEXT DEFAULT NULL,
                    scenario_conservative TINYINT(1) NOT NULL DEFAULT 0,
                    scenario_base TINYINT(1) NOT NULL DEFAULT 0,
                    scenario_optimistic TINYINT(1) NOT NULL DEFAULT 0,
                    seed_from_history TINYINT(1) NOT NULL DEFAULT 0,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NULL DEFAULT NULL,
                    PRIMARY KEY (id),
                    UNIQUE KEY uk_scenario_assumptions_scenario_id (scenario_id),
                    CONSTRAINT fk_scenario_assumptions_scenario
                        FOREIGN KEY (scenario_id) REFERENCES scenarios (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $this->tableAvailability['scenario_assumptions'] = true;
        }
    }
}
