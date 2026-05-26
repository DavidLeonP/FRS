<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class AssumptionsRepository
{
    private $pdo;
    private $tableAvailability = [];
    private $scenarioRepository;

    public function __construct(PDO $pdo, ?ScenarioRepository $scenarioRepository = null)
    {
        $this->pdo = $pdo;
        $this->scenarioRepository = $scenarioRepository;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByAnalysisCaseId(int $analysisCaseId): ?array
    {
        if (!$this->hasTable('analysis_case_assumptions')) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT id,
                    analysis_case_id,
                    forecast_horizon,
                    base_sales,
                    growth_rate,
                    variable_cost_rate,
                    fixed_costs,
                    collection_days,
                    payment_days,
                    inventory_days,
                    capex_plan,
                    debt_amount,
                    interest_rate,
                    debt_term_months,
                    tax_rate,
                    dividend_policy,
                    minimum_cash_threshold,
                    discount_rate,
                    sales_notes,
                    financing_notes,
                    benchmark_notes,
                    scenario_conservative,
                    scenario_base,
                    scenario_optimistic,
                    seed_from_history,
                    created_at,
                    updated_at
             FROM analysis_case_assumptions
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
        $this->ensureAssumptionsTable();
        $this->ensureAnalysisCaseExists($analysisCaseId);

        $existing = $this->findByAnalysisCaseId($analysisCaseId);

        if ($existing === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO analysis_case_assumptions (
                    analysis_case_id, forecast_horizon, base_sales, growth_rate, variable_cost_rate,
                    fixed_costs, collection_days, payment_days, inventory_days, capex_plan,
                    debt_amount, interest_rate, debt_term_months, tax_rate, dividend_policy,
                    minimum_cash_threshold, discount_rate, sales_notes, financing_notes,
                    benchmark_notes, scenario_conservative, scenario_base, scenario_optimistic,
                    seed_from_history
                 ) VALUES (
                    :analysis_case_id, :forecast_horizon, :base_sales, :growth_rate, :variable_cost_rate,
                    :fixed_costs, :collection_days, :payment_days, :inventory_days, :capex_plan,
                    :debt_amount, :interest_rate, :debt_term_months, :tax_rate, :dividend_policy,
                    :minimum_cash_threshold, :discount_rate, :sales_notes, :financing_notes,
                    :benchmark_notes, :scenario_conservative, :scenario_base, :scenario_optimistic,
                    :seed_from_history
                 )'
            );
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE analysis_case_assumptions
                 SET forecast_horizon = :forecast_horizon,
                     base_sales = :base_sales,
                     growth_rate = :growth_rate,
                     variable_cost_rate = :variable_cost_rate,
                     fixed_costs = :fixed_costs,
                     collection_days = :collection_days,
                     payment_days = :payment_days,
                     inventory_days = :inventory_days,
                     capex_plan = :capex_plan,
                     debt_amount = :debt_amount,
                     interest_rate = :interest_rate,
                     debt_term_months = :debt_term_months,
                     tax_rate = :tax_rate,
                     dividend_policy = :dividend_policy,
                     minimum_cash_threshold = :minimum_cash_threshold,
                     discount_rate = :discount_rate,
                     sales_notes = :sales_notes,
                     financing_notes = :financing_notes,
                     benchmark_notes = :benchmark_notes,
                     scenario_conservative = :scenario_conservative,
                     scenario_base = :scenario_base,
                     scenario_optimistic = :scenario_optimistic,
                     seed_from_history = :seed_from_history,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE analysis_case_id = :analysis_case_id'
            );
        }

        $statement->execute($payload + ['analysis_case_id' => $analysisCaseId]);

        return $this->findByAnalysisCaseId($analysisCaseId) ?? [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByScenarioId(int $scenarioId): ?array
    {
        if (!$this->hasTable('scenario_assumptions')) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT sa.id,
                    sa.scenario_id,
                    s.analysis_case_id,
                    sa.forecast_horizon,
                    sa.base_sales,
                    sa.growth_rate,
                    sa.variable_cost_rate,
                    sa.fixed_costs,
                    sa.collection_days,
                    sa.payment_days,
                    sa.inventory_days,
                    sa.capex_plan,
                    sa.debt_amount,
                    sa.interest_rate,
                    sa.debt_term_months,
                    sa.tax_rate,
                    sa.dividend_policy,
                    sa.minimum_cash_threshold,
                    sa.discount_rate,
                    sa.sales_notes,
                    sa.financing_notes,
                    sa.benchmark_notes,
                    sa.scenario_conservative,
                    sa.scenario_base,
                    sa.scenario_optimistic,
                    sa.seed_from_history,
                    sa.created_at,
                    sa.updated_at
             FROM scenario_assumptions sa
             INNER JOIN scenarios s ON s.id = sa.scenario_id
             WHERE sa.scenario_id = :scenario_id
             LIMIT 1'
        );
        $statement->execute(['scenario_id' => $scenarioId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsertForScenario(int $scenarioId, array $payload): array
    {
        if ($this->scenarioRepository !== null) {
            $this->scenarioRepository->ensureScenarioAssumptionsTable();
        } else {
            $this->ensureScenarioAssumptionsTable();
        }

        $this->ensureScenarioExists($scenarioId);
        $existing = $this->findByScenarioId($scenarioId);

        if ($existing === null) {
            $statement = $this->pdo->prepare(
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
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE scenario_assumptions
                 SET forecast_horizon = :forecast_horizon,
                     base_sales = :base_sales,
                     growth_rate = :growth_rate,
                     variable_cost_rate = :variable_cost_rate,
                     fixed_costs = :fixed_costs,
                     collection_days = :collection_days,
                     payment_days = :payment_days,
                     inventory_days = :inventory_days,
                     capex_plan = :capex_plan,
                     debt_amount = :debt_amount,
                     interest_rate = :interest_rate,
                     debt_term_months = :debt_term_months,
                     tax_rate = :tax_rate,
                     dividend_policy = :dividend_policy,
                     minimum_cash_threshold = :minimum_cash_threshold,
                     discount_rate = :discount_rate,
                     sales_notes = :sales_notes,
                     financing_notes = :financing_notes,
                     benchmark_notes = :benchmark_notes,
                     scenario_conservative = :scenario_conservative,
                     scenario_base = :scenario_base,
                     scenario_optimistic = :scenario_optimistic,
                     seed_from_history = :seed_from_history,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE scenario_id = :scenario_id'
            );
        }

        $statement->execute($payload + ['scenario_id' => $scenarioId]);

        return $this->findByScenarioId($scenarioId) ?? [];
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

    private function ensureScenarioExists(int $scenarioId): void
    {
        $statement = $this->pdo->prepare(
            'SELECT id
             FROM scenarios
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $scenarioId]);

        if ($statement->fetchColumn() === false) {
            throw new \RuntimeException('The scenario does not exist.');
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

    private function ensureAssumptionsTable(): void
    {
        if ($this->hasTable('analysis_case_assumptions')) {
            return;
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS analysis_case_assumptions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                analysis_case_id BIGINT UNSIGNED NOT NULL,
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
                scenario_conservative TINYINT(1) NOT NULL DEFAULT 1,
                scenario_base TINYINT(1) NOT NULL DEFAULT 1,
                scenario_optimistic TINYINT(1) NOT NULL DEFAULT 1,
                seed_from_history TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uk_analysis_case_assumptions_case_id (analysis_case_id),
                CONSTRAINT fk_analysis_case_assumptions_case
                    FOREIGN KEY (analysis_case_id) REFERENCES analysis_cases (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $this->tableAvailability['analysis_case_assumptions'] = true;
    }

    private function ensureScenarioAssumptionsTable(): void
    {
        if ($this->hasTable('scenario_assumptions')) {
            return;
        }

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
