<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class DatabaseInitializer
{
    private $pdo;
    private $schemaPath;

    public function __construct(PDO $pdo, string $schemaPath)
    {
        $this->pdo = $pdo;
        $this->schemaPath = $schemaPath;
    }

    public function initialize(): void
    {
        $schemaSql = file_get_contents($this->schemaPath);

        if ($schemaSql === false) {
            throw new \RuntimeException('Unable to read database schema file.');
        }

        $this->pdo->exec($schemaSql);
        $this->applyCompatibilityMigrations();
        $this->seedDemoData();
    }

    private function applyCompatibilityMigrations(): void
    {
        $this->ensureColumn('reporting_periods', 'status', "ALTER TABLE reporting_periods ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'open'");
        $this->ensureColumn('reporting_periods', 'closed_by', 'ALTER TABLE reporting_periods ADD COLUMN closed_by VARCHAR(100) NULL');
        $this->ensureColumn('reporting_periods', 'closed_at', 'ALTER TABLE reporting_periods ADD COLUMN closed_at TIMESTAMP NULL');
        $this->ensureColumn('reporting_periods', 'reopened_by', 'ALTER TABLE reporting_periods ADD COLUMN reopened_by VARCHAR(100) NULL');
        $this->ensureColumn('reporting_periods', 'reopened_at', 'ALTER TABLE reporting_periods ADD COLUMN reopened_at TIMESTAMP NULL');

        $this->ensureColumn('journal_entries', 'cancelled_by', 'ALTER TABLE journal_entries ADD COLUMN cancelled_by VARCHAR(100) NULL');
        $this->ensureColumn('journal_entries', 'reversed_by', 'ALTER TABLE journal_entries ADD COLUMN reversed_by VARCHAR(100) NULL');
        $this->ensureColumn('journal_entries', 'cancelled_at', 'ALTER TABLE journal_entries ADD COLUMN cancelled_at TIMESTAMP NULL');
        $this->ensureColumn('journal_entries', 'reversed_at', 'ALTER TABLE journal_entries ADD COLUMN reversed_at TIMESTAMP NULL');
        $this->ensureColumn('journal_entries', 'cancel_reason', 'ALTER TABLE journal_entries ADD COLUMN cancel_reason VARCHAR(255) NULL');
        $this->ensureColumn('journal_entries', 'reversal_reason', 'ALTER TABLE journal_entries ADD COLUMN reversal_reason VARCHAR(255) NULL');
        $this->ensureColumn('journal_entries', 'reversal_of_entry_id', 'ALTER TABLE journal_entries ADD COLUMN reversal_of_entry_id BIGINT UNSIGNED NULL');
        $this->ensureColumn('journal_entries', 'reversal_entry_id', 'ALTER TABLE journal_entries ADD COLUMN reversal_entry_id BIGINT UNSIGNED NULL');

        $this->ensureColumn('movements', 'approved_by', 'ALTER TABLE movements ADD COLUMN approved_by VARCHAR(100) NULL');
        $this->ensureColumn('movements', 'posted_by', 'ALTER TABLE movements ADD COLUMN posted_by VARCHAR(100) NULL');
        $this->ensureColumn('movements', 'cancelled_by', 'ALTER TABLE movements ADD COLUMN cancelled_by VARCHAR(100) NULL');
        $this->ensureColumn('movements', 'reversed_by', 'ALTER TABLE movements ADD COLUMN reversed_by VARCHAR(100) NULL');
        $this->ensureColumn('movements', 'approved_at', 'ALTER TABLE movements ADD COLUMN approved_at TIMESTAMP NULL');
        $this->ensureColumn('movements', 'posted_at', 'ALTER TABLE movements ADD COLUMN posted_at TIMESTAMP NULL');
        $this->ensureColumn('movements', 'cancelled_at', 'ALTER TABLE movements ADD COLUMN cancelled_at TIMESTAMP NULL');
        $this->ensureColumn('movements', 'reversed_at', 'ALTER TABLE movements ADD COLUMN reversed_at TIMESTAMP NULL');
        $this->ensureColumn('movements', 'cancel_reason', 'ALTER TABLE movements ADD COLUMN cancel_reason VARCHAR(255) NULL');
        $this->ensureColumn('movements', 'reversal_reason', 'ALTER TABLE movements ADD COLUMN reversal_reason VARCHAR(255) NULL');
        $this->ensureColumn('movements', 'reversal_of_movement_id', 'ALTER TABLE movements ADD COLUMN reversal_of_movement_id BIGINT UNSIGNED NULL');
        $this->ensureColumn('movements', 'reversal_movement_id', 'ALTER TABLE movements ADD COLUMN reversal_movement_id BIGINT UNSIGNED NULL');
    }

    private function seedDemoData(): void
    {
        $organizationCount = (int) $this->pdo->query('SELECT COUNT(*) FROM organizations')->fetchColumn();

        if ($organizationCount === 0) {
            $statement = $this->pdo->prepare(
                'INSERT INTO organizations (name, industry, country, currency) VALUES (:name, :industry, :country, :currency)'
            );
            $statement->execute([
                'name' => 'Demo Financial Company',
                'industry' => 'Financial Services',
                'country' => 'EC',
                'currency' => 'USD',
            ]);
        }

        $analysisCaseCount = (int) $this->pdo->query('SELECT COUNT(*) FROM analysis_cases')->fetchColumn();

        if ($analysisCaseCount === 0) {
            $organizationId = (int) $this->pdo->query('SELECT id FROM organizations ORDER BY id ASC LIMIT 1')->fetchColumn();
            $statement = $this->pdo->prepare(
                'INSERT INTO analysis_cases (organization_id, mode, title, objective, status) VALUES (:organization_id, :mode, :title, :objective, :status)'
            );
            $statement->execute([
                'organization_id' => $organizationId,
                'mode' => 'company',
                'title' => 'Initial Financial Diagnostic',
                'objective' => 'Base case for accounting and reporting tests.',
                'status' => 'draft',
            ]);
        }
    }

    private function ensureColumn(string $table, string $column, string $alterSql): void
    {
        $databaseName = (string) $this->pdo->query('SELECT DATABASE()')->fetchColumn();
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = :schema
               AND TABLE_NAME = :table_name
               AND COLUMN_NAME = :column_name'
        );
        $statement->execute([
            'schema' => $databaseName,
            'table_name' => $table,
            'column_name' => $column,
        ]);

        if ((int) $statement->fetchColumn() === 0) {
            $this->pdo->exec($alterSql);
        }
    }
}
