<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class MovementRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByAnalysisCase(int $analysisCaseId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, analysis_case_id, movement_type, movement_status, document_number,
                    document_date, posting_date, currency, counterparty_name, source_type,
                    created_by, approved_by, posted_by, cancelled_by, reversed_by, created_at,
                    approved_at, posted_at, cancelled_at, reversed_at, cancel_reason,
                    reversal_reason, reversal_of_movement_id, reversal_movement_id
             FROM movements
             WHERE analysis_case_id = :analysis_case_id
             ORDER BY created_at DESC, id DESC'
        );
        $statement->execute(['analysis_case_id' => $analysisCaseId]);
        $movements = $statement->fetchAll();

        return array_map([$this, 'attachLines'], $movements);
    }

    /**
     * @param array<string, mixed> $movement
     * @return array<string, mixed>
     */
    public function create(array $movement): array
    {
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO movements (
                    analysis_case_id, movement_type, movement_status, document_number,
                    document_date, posting_date, currency, counterparty_name, source_type, created_by
                 ) VALUES (
                    :analysis_case_id, :movement_type, :movement_status, :document_number,
                    :document_date, :posting_date, :currency, :counterparty_name, :source_type, :created_by
                 )'
            );
            $statement->execute([
                'analysis_case_id' => $movement['analysis_case_id'],
                'movement_type' => $movement['movement_type'],
                'movement_status' => $movement['movement_status'],
                'document_number' => $movement['document_number'],
                'document_date' => $movement['document_date'],
                'posting_date' => $movement['posting_date'],
                'currency' => $movement['currency'],
                'counterparty_name' => $movement['counterparty_name'] !== '' ? $movement['counterparty_name'] : null,
                'source_type' => $movement['source_type'],
                'created_by' => $movement['created_by'],
            ]);

            $movementId = (int) $this->pdo->lastInsertId();
            $lineStatement = $this->pdo->prepare(
                'INSERT INTO movement_lines (
                    movement_id, normalized_account_code, normalized_account_name,
                    debit_amount, credit_amount, notes
                 ) VALUES (
                    :movement_id, :normalized_account_code, :normalized_account_name,
                    :debit_amount, :credit_amount, :notes
                 )'
            );

            foreach ($movement['lines'] as $line) {
                $lineStatement->execute([
                    'movement_id' => $movementId,
                    'normalized_account_code' => $line['normalized_account_code'],
                    'normalized_account_name' => $line['normalized_account_name'],
                    'debit_amount' => $line['debit_amount'],
                    'credit_amount' => $line['credit_amount'],
                    'notes' => $line['notes'] !== '' ? $line['notes'] : null,
                ]);
            }

            $this->pdo->commit();

            return $this->find($movementId) ?? [];
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function approve(int $movementId, string $username): array
    {
        $statement = $this->pdo->prepare(
            'UPDATE movements
             SET movement_status = "approved", approved_by = :approved_by, approved_at = CURRENT_TIMESTAMP
             WHERE id = :id AND movement_status = "draft"'
        );
        $statement->execute([
            'id' => $movementId,
            'approved_by' => $username,
        ]);

        if ($statement->rowCount() === 0) {
            throw new \RuntimeException('Only draft movements can be approved.');
        }

        return $this->find($movementId) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function post(int $movementId, string $username): array
    {
        $statement = $this->pdo->prepare(
            'UPDATE movements
             SET movement_status = "posted", posted_by = :posted_by, posted_at = CURRENT_TIMESTAMP
             WHERE id = :id AND movement_status = "approved"'
        );
        $statement->execute([
            'id' => $movementId,
            'posted_by' => $username,
        ]);

        if ($statement->rowCount() === 0) {
            throw new \RuntimeException('Only approved movements can be posted.');
        }

        return $this->find($movementId) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function cancel(int $movementId, string $username, string $reason): array
    {
        $statement = $this->pdo->prepare(
            'UPDATE movements
             SET movement_status = "cancelled",
                 cancelled_by = :cancelled_by,
                 cancelled_at = CURRENT_TIMESTAMP,
                 cancel_reason = :cancel_reason
             WHERE id = :id
               AND movement_status IN ("draft", "approved")'
        );
        $statement->execute([
            'id' => $movementId,
            'cancelled_by' => $username,
            'cancel_reason' => $reason !== '' ? $reason : null,
        ]);

        if ($statement->rowCount() === 0) {
            throw new \RuntimeException('Only draft or approved movements can be cancelled.');
        }

        return $this->find($movementId) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function reverse(int $movementId, string $username, string $reversalDate, string $reason): array
    {
        $original = $this->find($movementId);

        if ($original === null) {
            throw new \RuntimeException('Movement not found.');
        }

        if (($original['movement_status'] ?? '') !== 'posted') {
            throw new \RuntimeException('Only posted movements can be reversed.');
        }

        if (!empty($original['reversal_movement_id']) || !empty($original['reversal_of_movement_id'])) {
            throw new \RuntimeException('This movement has already been reversed.');
        }

        $this->pdo->beginTransaction();

        try {
            $insert = $this->pdo->prepare(
                'INSERT INTO movements (
                    analysis_case_id, movement_type, movement_status, document_number, document_date,
                    posting_date, currency, counterparty_name, source_type, created_by,
                    posted_by, posted_at, reversal_of_movement_id, reversal_reason
                 ) VALUES (
                    :analysis_case_id, :movement_type, :movement_status, :document_number, :document_date,
                    :posting_date, :currency, :counterparty_name, :source_type, :created_by,
                    :posted_by, CURRENT_TIMESTAMP, :reversal_of_movement_id, :reversal_reason
                 )'
            );
            $insert->execute([
                'analysis_case_id' => $original['analysis_case_id'],
                'movement_type' => 'reversal',
                'movement_status' => 'posted',
                'document_number' => (($original['document_number'] ?? '') !== '' ? $original['document_number'] : 'MOV-' . $original['id']) . '-REV',
                'document_date' => $reversalDate,
                'posting_date' => $reversalDate,
                'currency' => $original['currency'],
                'counterparty_name' => $original['counterparty_name'],
                'source_type' => $original['source_type'],
                'created_by' => $username,
                'posted_by' => $username,
                'reversal_of_movement_id' => $original['id'],
                'reversal_reason' => $reason !== '' ? $reason : null,
            ]);

            $reversalId = (int) $this->pdo->lastInsertId();
            $lineStatement = $this->pdo->prepare(
                'INSERT INTO movement_lines (
                    movement_id, normalized_account_code, normalized_account_name,
                    debit_amount, credit_amount, notes
                 ) VALUES (
                    :movement_id, :normalized_account_code, :normalized_account_name,
                    :debit_amount, :credit_amount, :notes
                 )'
            );

            foreach ($original['lines'] as $line) {
                $lineStatement->execute([
                    'movement_id' => $reversalId,
                    'normalized_account_code' => $line['normalized_account_code'],
                    'normalized_account_name' => $line['normalized_account_name'],
                    'debit_amount' => $line['credit_amount'],
                    'credit_amount' => $line['debit_amount'],
                    'notes' => (($line['notes'] ?? '') !== '' ? $line['notes'] . ' | ' : '') . 'Auto reversal',
                ]);
            }

            $updateOriginal = $this->pdo->prepare(
                'UPDATE movements
                 SET movement_status = "reversed",
                     reversed_by = :reversed_by,
                     reversed_at = CURRENT_TIMESTAMP,
                     reversal_reason = :reversal_reason,
                     reversal_movement_id = :reversal_movement_id
                 WHERE id = :id'
            );
            $updateOriginal->execute([
                'id' => $original['id'],
                'reversed_by' => $username,
                'reversal_reason' => $reason !== '' ? $reason : null,
                'reversal_movement_id' => $reversalId,
            ]);

            $this->pdo->commit();

            return [
                'original_movement' => $this->find($movementId),
                'reversal_movement' => $this->find($reversalId),
            ];
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $movementId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, analysis_case_id, movement_type, movement_status, document_number,
                    document_date, posting_date, currency, counterparty_name, source_type,
                    created_by, approved_by, posted_by, cancelled_by, reversed_by, created_at,
                    approved_at, posted_at, cancelled_at, reversed_at, cancel_reason,
                    reversal_reason, reversal_of_movement_id, reversal_movement_id
             FROM movements
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $movementId]);
        $movement = $statement->fetch();

        if (!$movement) {
            return null;
        }

        return $this->attachLines($movement);
    }

    /**
     * @param array<string, mixed> $movement
     * @return array<string, mixed>
     */
    private function attachLines(array $movement): array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                id,
                normalized_account_code,
                normalized_account_name,
                debit_amount,
                credit_amount,
                COALESCE(notes, "") AS notes
             FROM movement_lines
             WHERE movement_id = :movement_id
             ORDER BY id ASC'
        );
        $statement->execute(['movement_id' => $movement['id']]);
        $movement['lines'] = $statement->fetchAll();

        return $movement;
    }
}
