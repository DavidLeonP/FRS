<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class FinancialDataRepository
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
        if (!$this->hasTable('analysis_case_financial_data')) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT id,
                    analysis_case_id,
                    financial_base,
                    periodicity,
                    historical_periods,
                    cutoff_date,
                    primary_period_label,
                    comparison_period_label,
                    source_notes,
                    balance_sheet_file_name,
                    income_statement_file_name,
                    cash_flow_file_name,
                    notes_support_file_name,
                    current_assets,
                    non_current_assets,
                    current_liabilities,
                    non_current_liabilities,
                    equity,
                    revenue,
                    cost_of_sales,
                    operating_expenses,
                    financing_cost,
                    net_income,
                    operating_cash_flow,
                    financing_cash_flow,
                    validated_balance_equation,
                    validated_subtotals,
                    validated_duplicates,
                    validated_negative_values,
                    validated_mapping_ready,
                    validated_reconciliation_needed,
                    created_at,
                    updated_at
             FROM analysis_case_financial_data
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
        $this->ensureFinancialDataTable();
        $this->ensureAnalysisCaseExists($analysisCaseId);

        $existing = $this->findByAnalysisCaseId($analysisCaseId);

        if ($existing === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO analysis_case_financial_data (
                    analysis_case_id, financial_base, periodicity, historical_periods, cutoff_date,
                    primary_period_label, comparison_period_label, source_notes, balance_sheet_file_name,
                    income_statement_file_name, cash_flow_file_name, notes_support_file_name,
                    current_assets, non_current_assets, current_liabilities, non_current_liabilities,
                    equity, revenue, cost_of_sales, operating_expenses, financing_cost, net_income,
                    operating_cash_flow, financing_cash_flow, validated_balance_equation,
                    validated_subtotals, validated_duplicates, validated_negative_values,
                    validated_mapping_ready, validated_reconciliation_needed
                 ) VALUES (
                    :analysis_case_id, :financial_base, :periodicity, :historical_periods, :cutoff_date,
                    :primary_period_label, :comparison_period_label, :source_notes, :balance_sheet_file_name,
                    :income_statement_file_name, :cash_flow_file_name, :notes_support_file_name,
                    :current_assets, :non_current_assets, :current_liabilities, :non_current_liabilities,
                    :equity, :revenue, :cost_of_sales, :operating_expenses, :financing_cost, :net_income,
                    :operating_cash_flow, :financing_cash_flow, :validated_balance_equation,
                    :validated_subtotals, :validated_duplicates, :validated_negative_values,
                    :validated_mapping_ready, :validated_reconciliation_needed
                 )'
            );
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE analysis_case_financial_data
                 SET financial_base = :financial_base,
                     periodicity = :periodicity,
                     historical_periods = :historical_periods,
                     cutoff_date = :cutoff_date,
                     primary_period_label = :primary_period_label,
                     comparison_period_label = :comparison_period_label,
                     source_notes = :source_notes,
                     balance_sheet_file_name = :balance_sheet_file_name,
                     income_statement_file_name = :income_statement_file_name,
                     cash_flow_file_name = :cash_flow_file_name,
                     notes_support_file_name = :notes_support_file_name,
                     current_assets = :current_assets,
                     non_current_assets = :non_current_assets,
                     current_liabilities = :current_liabilities,
                     non_current_liabilities = :non_current_liabilities,
                     equity = :equity,
                     revenue = :revenue,
                     cost_of_sales = :cost_of_sales,
                     operating_expenses = :operating_expenses,
                     financing_cost = :financing_cost,
                     net_income = :net_income,
                     operating_cash_flow = :operating_cash_flow,
                     financing_cash_flow = :financing_cash_flow,
                     validated_balance_equation = :validated_balance_equation,
                     validated_subtotals = :validated_subtotals,
                     validated_duplicates = :validated_duplicates,
                     validated_negative_values = :validated_negative_values,
                     validated_mapping_ready = :validated_mapping_ready,
                     validated_reconciliation_needed = :validated_reconciliation_needed,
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

    private function ensureFinancialDataTable(): void
    {
        if ($this->hasTable('analysis_case_financial_data')) {
            return;
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS analysis_case_financial_data (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                analysis_case_id BIGINT UNSIGNED NOT NULL,
                financial_base VARCHAR(30) NOT NULL DEFAULT \'statements\',
                periodicity VARCHAR(20) NOT NULL DEFAULT \'yearly\',
                historical_periods INT NOT NULL DEFAULT 3,
                cutoff_date DATE DEFAULT NULL,
                primary_period_label VARCHAR(60) DEFAULT NULL,
                comparison_period_label VARCHAR(60) DEFAULT NULL,
                source_notes TEXT DEFAULT NULL,
                balance_sheet_file_name VARCHAR(255) DEFAULT NULL,
                income_statement_file_name VARCHAR(255) DEFAULT NULL,
                cash_flow_file_name VARCHAR(255) DEFAULT NULL,
                notes_support_file_name VARCHAR(255) DEFAULT NULL,
                current_assets DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                non_current_assets DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                current_liabilities DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                non_current_liabilities DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                equity DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                revenue DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                cost_of_sales DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                operating_expenses DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                financing_cost DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                net_income DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                operating_cash_flow DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                financing_cash_flow DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                validated_balance_equation TINYINT(1) NOT NULL DEFAULT 0,
                validated_subtotals TINYINT(1) NOT NULL DEFAULT 0,
                validated_duplicates TINYINT(1) NOT NULL DEFAULT 0,
                validated_negative_values TINYINT(1) NOT NULL DEFAULT 0,
                validated_mapping_ready TINYINT(1) NOT NULL DEFAULT 0,
                validated_reconciliation_needed TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uk_analysis_case_financial_data_case_id (analysis_case_id),
                CONSTRAINT fk_analysis_case_financial_data_case
                    FOREIGN KEY (analysis_case_id) REFERENCES analysis_cases (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $this->tableAvailability['analysis_case_financial_data'] = true;
    }
}
