<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class StatementRepository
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
    public function listByPeriod(int $periodId): array
    {
        if (!$this->hasTable('statements') || !$this->hasTable('statement_lines')) {
            return [];
        }

        $statement = $this->pdo->prepare(
            'SELECT s.id,
                    s.reporting_period_id,
                    s.statement_type,
                    s.source_type,
                    s.source_reference,
                    s.validation_status,
                    s.created_by,
                    s.created_at,
                    COUNT(sl.id) AS line_count,
                    SUM(CASE WHEN sl.normalized_account_code IS NOT NULL AND sl.normalized_account_code <> "" THEN 1 ELSE 0 END) AS mapped_lines
             FROM statements s
             LEFT JOIN statement_lines sl ON sl.statement_id = s.id
             WHERE s.reporting_period_id = :period_id
             GROUP BY s.id, s.reporting_period_id, s.statement_type, s.source_type,
                      s.source_reference, s.validation_status, s.created_by, s.created_at
             ORDER BY s.created_at DESC, s.id DESC'
        );
        $statement->execute(['period_id' => $periodId]);

        return $statement->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $statementId): ?array
    {
        if (!$this->hasTable('statements') || !$this->hasTable('statement_lines')) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT id,
                    reporting_period_id,
                    statement_type,
                    source_type,
                    source_reference,
                    validation_status,
                    created_by,
                    created_at,
                    updated_at
             FROM statements
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $statementId]);
        $header = $statement->fetch();

        if ($header === false) {
            return null;
        }

        $linesStatement = $this->pdo->prepare(
            'SELECT id,
                    statement_id,
                    raw_account_code,
                    raw_account_name,
                    normalized_account_code,
                    normalized_account_name,
                    account_group,
                    amount,
                    sign_convention,
                    notes
             FROM statement_lines
             WHERE statement_id = :statement_id
             ORDER BY id ASC'
        );
        $linesStatement->execute(['statement_id' => $statementId]);
        $header['lines'] = $linesStatement->fetchAll();

        return $header;
    }

    /**
     * @param array<string, mixed> $statementPayload
     * @param array<int, array<string, mixed>> $lines
     * @return array<string, mixed>
     */
    public function create(int $periodId, array $statementPayload, array $lines): array
    {
        $this->ensureStatementsTables();
        $this->assertPeriodExists($periodId);
        $this->assertStatementTypeAvailable($periodId, (string) $statementPayload['statement_type']);

        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO statements (
                    reporting_period_id, statement_type, source_type, source_reference,
                    validation_status, created_by
                 ) VALUES (
                    :reporting_period_id, :statement_type, :source_type, :source_reference,
                    :validation_status, :created_by
                 )'
            );
            $statement->execute([
                'reporting_period_id' => $periodId,
                'statement_type' => $statementPayload['statement_type'],
                'source_type' => $statementPayload['source_type'],
                'source_reference' => $statementPayload['source_reference'],
                'validation_status' => $statementPayload['validation_status'],
                'created_by' => $statementPayload['created_by'],
            ]);

            $statementId = (int) $this->pdo->lastInsertId();
            $lineStatement = $this->pdo->prepare(
                'INSERT INTO statement_lines (
                    statement_id, raw_account_code, raw_account_name, normalized_account_code,
                    normalized_account_name, account_group, amount, sign_convention, notes
                 ) VALUES (
                    :statement_id, :raw_account_code, :raw_account_name, :normalized_account_code,
                    :normalized_account_name, :account_group, :amount, :sign_convention, :notes
                 )'
            );

            foreach ($lines as $line) {
                $lineStatement->execute([
                    'statement_id' => $statementId,
                    'raw_account_code' => $line['raw_account_code'],
                    'raw_account_name' => $line['raw_account_name'],
                    'normalized_account_code' => $line['normalized_account_code'],
                    'normalized_account_name' => $line['normalized_account_name'],
                    'account_group' => $line['account_group'],
                    'amount' => $line['amount'],
                    'sign_convention' => $line['sign_convention'],
                    'notes' => $line['notes'],
                ]);
            }

            $this->pdo->commit();

            return $this->find($statementId) ?? [];
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     * @return array<string, mixed>
     */
    public function mapLines(int $statementId, array $lines, string $validationStatus): array
    {
        $this->ensureStatementsTables();

        if ($this->find($statementId) === null) {
            throw new \RuntimeException('The statement does not exist.');
        }

        $this->pdo->beginTransaction();

        try {
            $lineStatement = $this->pdo->prepare(
                'UPDATE statement_lines
                 SET normalized_account_code = :normalized_account_code,
                     normalized_account_name = :normalized_account_name,
                     account_group = :account_group,
                     notes = :notes
                 WHERE id = :id
                   AND statement_id = :statement_id'
            );

            foreach ($lines as $line) {
                $lineStatement->execute([
                    'id' => $line['id'],
                    'statement_id' => $statementId,
                    'normalized_account_code' => $line['normalized_account_code'],
                    'normalized_account_name' => $line['normalized_account_name'],
                    'account_group' => $line['account_group'],
                    'notes' => $line['notes'],
                ]);
            }

            $statusStatement = $this->pdo->prepare(
                'UPDATE statements
                 SET validation_status = :validation_status,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );
            $statusStatement->execute([
                'id' => $statementId,
                'validation_status' => $validationStatus,
            ]);

            $this->pdo->commit();

            return $this->find($statementId) ?? [];
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    private function assertPeriodExists(int $periodId): void
    {
        $statement = $this->pdo->prepare(
            'SELECT id
             FROM reporting_periods
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $periodId]);

        if ($statement->fetchColumn() === false) {
            throw new \RuntimeException('The reporting period does not exist.');
        }
    }

    private function assertStatementTypeAvailable(int $periodId, string $statementType): void
    {
        $statement = $this->pdo->prepare(
            'SELECT id
             FROM statements
             WHERE reporting_period_id = :reporting_period_id
               AND statement_type = :statement_type
             LIMIT 1'
        );
        $statement->execute([
            'reporting_period_id' => $periodId,
            'statement_type' => $statementType,
        ]);

        if ($statement->fetchColumn() !== false) {
            throw new \RuntimeException('A statement of this type already exists for the selected period.');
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

    private function ensureStatementsTables(): void
    {
        if (!$this->hasTable('statements')) {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS statements (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    reporting_period_id BIGINT UNSIGNED NOT NULL,
                    statement_type VARCHAR(30) NOT NULL,
                    source_type VARCHAR(30) NOT NULL DEFAULT \'manual\',
                    source_reference VARCHAR(255) DEFAULT NULL,
                    validation_status VARCHAR(30) NOT NULL DEFAULT \'draft\',
                    created_by VARCHAR(100) NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NULL DEFAULT NULL,
                    PRIMARY KEY (id),
                    KEY idx_statements_reporting_period_id (reporting_period_id),
                    CONSTRAINT fk_statement_period
                        FOREIGN KEY (reporting_period_id) REFERENCES reporting_periods (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $this->tableAvailability['statements'] = true;
        }

        if (!$this->hasTable('statement_lines')) {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS statement_lines (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    statement_id BIGINT UNSIGNED NOT NULL,
                    raw_account_code VARCHAR(30) DEFAULT NULL,
                    raw_account_name VARCHAR(150) NOT NULL,
                    normalized_account_code VARCHAR(30) DEFAULT NULL,
                    normalized_account_name VARCHAR(150) DEFAULT NULL,
                    account_group VARCHAR(60) DEFAULT NULL,
                    amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    sign_convention VARCHAR(20) NOT NULL DEFAULT \'positive\',
                    notes TEXT DEFAULT NULL,
                    PRIMARY KEY (id),
                    KEY idx_statement_lines_statement_id (statement_id),
                    CONSTRAINT fk_statement_line_statement
                        FOREIGN KEY (statement_id) REFERENCES statements (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $this->tableAvailability['statement_lines'] = true;
        }
    }
}
