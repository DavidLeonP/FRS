<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class JournalEntryRepository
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
            'SELECT id, analysis_case_id, entry_type, status, document_number, reference, description,
                    document_date, posting_date, currency, total_debit, total_credit, created_by,
                    approved_by, posted_by, cancelled_by, reversed_by, created_at, approved_at, posted_at,
                    cancelled_at, reversed_at, cancel_reason, reversal_reason, reversal_of_entry_id, reversal_entry_id
             FROM journal_entries
             WHERE analysis_case_id = :analysis_case_id
             ORDER BY created_at DESC, id DESC'
        );
        $statement->execute(['analysis_case_id' => $analysisCaseId]);

        $entries = $statement->fetchAll();

        return array_map([$this, 'attachLines'], $entries);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $entryId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, analysis_case_id, entry_type, status, document_number, reference, description,
                    document_date, posting_date, currency, total_debit, total_credit, created_by,
                    approved_by, posted_by, cancelled_by, reversed_by, created_at, approved_at, posted_at,
                    cancelled_at, reversed_at, cancel_reason, reversal_reason, reversal_of_entry_id, reversal_entry_id
             FROM journal_entries
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $entryId]);
        $entry = $statement->fetch();

        if (!$entry) {
            return null;
        }

        return $this->attachLines($entry);
    }

    /**
     * @param array<string, mixed> $entry
     * @return array<string, mixed>
     */
    public function create(array $entry): array
    {
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO journal_entries (
                    analysis_case_id, entry_type, status, document_number, reference, description,
                    document_date, posting_date, currency, total_debit, total_credit, created_by
                 ) VALUES (
                    :analysis_case_id, :entry_type, :status, :document_number, :reference, :description,
                    :document_date, :posting_date, :currency, :total_debit, :total_credit, :created_by
                 )'
            );
            $statement->execute([
                'analysis_case_id' => $entry['analysis_case_id'],
                'entry_type' => $entry['entry_type'],
                'status' => $entry['status'],
                'document_number' => $entry['document_number'] !== '' ? $entry['document_number'] : null,
                'reference' => $entry['reference'] !== '' ? $entry['reference'] : null,
                'description' => $entry['description'],
                'document_date' => $entry['document_date'],
                'posting_date' => $entry['posting_date'],
                'currency' => $entry['currency'],
                'total_debit' => $entry['total_debit'],
                'total_credit' => $entry['total_credit'],
                'created_by' => $entry['created_by'],
            ]);

            $entryId = (int) $this->pdo->lastInsertId();
            $lineStatement = $this->pdo->prepare(
                'INSERT INTO journal_entry_lines (
                    journal_entry_id, normalized_account_code, normalized_account_name,
                    debit_amount, credit_amount, notes
                 ) VALUES (
                    :journal_entry_id, :normalized_account_code, :normalized_account_name,
                    :debit_amount, :credit_amount, :notes
                 )'
            );

            foreach ($entry['lines'] as $line) {
                $lineStatement->execute([
                    'journal_entry_id' => $entryId,
                    'normalized_account_code' => $line['normalized_account_code'],
                    'normalized_account_name' => $line['normalized_account_name'],
                    'debit_amount' => $line['debit_amount'],
                    'credit_amount' => $line['credit_amount'],
                    'notes' => $line['notes'] !== '' ? $line['notes'] : null,
                ]);
            }

            $this->pdo->commit();

            return $this->find($entryId) ?? [];
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function approve(int $entryId, string $username): array
    {
        $statement = $this->pdo->prepare(
            'UPDATE journal_entries
             SET status = "approved", approved_by = :approved_by, approved_at = CURRENT_TIMESTAMP
             WHERE id = :id AND status = "draft"'
        );
        $statement->execute([
            'id' => $entryId,
            'approved_by' => $username,
        ]);

        if ($statement->rowCount() === 0) {
            throw new \RuntimeException('Only draft journal entries can be approved.');
        }

        return $this->find($entryId) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function cancel(int $entryId, string $username, string $reason): array
    {
        $statement = $this->pdo->prepare(
            'UPDATE journal_entries
             SET status = "cancelled",
                 cancelled_by = :cancelled_by,
                 cancelled_at = CURRENT_TIMESTAMP,
                 cancel_reason = :cancel_reason
             WHERE id = :id
               AND status IN ("draft", "approved")'
        );
        $statement->execute([
            'id' => $entryId,
            'cancelled_by' => $username,
            'cancel_reason' => $reason !== '' ? $reason : null,
        ]);

        if ($statement->rowCount() === 0) {
            throw new \RuntimeException('Only draft or approved journal entries can be cancelled.');
        }

        return $this->find($entryId) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function post(int $entryId, string $username): array
    {
        $statement = $this->pdo->prepare(
            'UPDATE journal_entries
             SET status = "posted", posted_by = :posted_by, posted_at = CURRENT_TIMESTAMP
             WHERE id = :id AND status = "approved"'
        );
        $statement->execute([
            'id' => $entryId,
            'posted_by' => $username,
        ]);

        if ($statement->rowCount() === 0) {
            throw new \RuntimeException('Only approved journal entries can be posted.');
        }

        return $this->find($entryId) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function reverse(int $entryId, string $username, string $reversalDate, string $reason): array
    {
        $original = $this->find($entryId);

        if ($original === null) {
            throw new \RuntimeException('Journal entry not found.');
        }

        if (($original['status'] ?? '') !== 'posted') {
            throw new \RuntimeException('Only posted journal entries can be reversed.');
        }

        if (!empty($original['reversal_entry_id']) || !empty($original['reversal_of_entry_id'])) {
            throw new \RuntimeException('This journal entry has already been reversed.');
        }

        $this->pdo->beginTransaction();

        try {
            $insert = $this->pdo->prepare(
                'INSERT INTO journal_entries (
                    analysis_case_id, entry_type, status, document_number, reference, description,
                    document_date, posting_date, currency, total_debit, total_credit, created_by,
                    posted_by, posted_at, reversal_of_entry_id, reversal_reason
                 ) VALUES (
                    :analysis_case_id, :entry_type, :status, :document_number, :reference, :description,
                    :document_date, :posting_date, :currency, :total_debit, :total_credit, :created_by,
                    :posted_by, CURRENT_TIMESTAMP, :reversal_of_entry_id, :reversal_reason
                 )'
            );
            $insert->execute([
                'analysis_case_id' => $original['analysis_case_id'],
                'entry_type' => 'reversal',
                'status' => 'posted',
                'document_number' => (($original['document_number'] ?? '') !== '' ? $original['document_number'] : 'ENTRY-' . $original['id']) . '-REV',
                'reference' => 'REV-' . $original['id'],
                'description' => 'Reversal of entry #' . $original['id'] . ': ' . ($original['description'] ?? ''),
                'document_date' => $reversalDate,
                'posting_date' => $reversalDate,
                'currency' => $original['currency'],
                'total_debit' => $original['total_credit'],
                'total_credit' => $original['total_debit'],
                'created_by' => $username,
                'posted_by' => $username,
                'reversal_of_entry_id' => $original['id'],
                'reversal_reason' => $reason !== '' ? $reason : null,
            ]);

            $reversalId = (int) $this->pdo->lastInsertId();
            $lineStatement = $this->pdo->prepare(
                'INSERT INTO journal_entry_lines (
                    journal_entry_id, normalized_account_code, normalized_account_name,
                    debit_amount, credit_amount, notes
                 ) VALUES (
                    :journal_entry_id, :normalized_account_code, :normalized_account_name,
                    :debit_amount, :credit_amount, :notes
                 )'
            );

            foreach ($original['lines'] as $line) {
                $lineStatement->execute([
                    'journal_entry_id' => $reversalId,
                    'normalized_account_code' => $line['normalized_account_code'],
                    'normalized_account_name' => $line['normalized_account_name'],
                    'debit_amount' => $line['credit_amount'],
                    'credit_amount' => $line['debit_amount'],
                    'notes' => (($line['notes'] ?? '') !== '' ? $line['notes'] . ' | ' : '') . 'Auto reversal',
                ]);
            }

            $updateOriginal = $this->pdo->prepare(
                'UPDATE journal_entries
                 SET status = "reversed",
                     reversed_by = :reversed_by,
                     reversed_at = CURRENT_TIMESTAMP,
                     reversal_reason = :reversal_reason,
                     reversal_entry_id = :reversal_entry_id
                 WHERE id = :id'
            );
            $updateOriginal->execute([
                'id' => $original['id'],
                'reversed_by' => $username,
                'reversal_reason' => $reason !== '' ? $reason : null,
                'reversal_entry_id' => $reversalId,
            ]);

            $this->pdo->commit();

            return [
                'original_entry' => $this->find($entryId),
                'reversal_entry' => $this->find($reversalId),
            ];
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function journalBook(int $analysisCaseId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, analysis_case_id, entry_type, status, document_number, reference, description,
                    document_date, posting_date, currency, total_debit, total_credit, created_by,
                    approved_by, posted_by, cancelled_by, reversed_by, created_at, approved_at, posted_at,
                    cancelled_at, reversed_at, cancel_reason, reversal_reason, reversal_of_entry_id, reversal_entry_id
             FROM journal_entries
             WHERE analysis_case_id = :analysis_case_id AND status IN ("posted", "reversed")
             ORDER BY posting_date ASC, id ASC'
        );
        $statement->execute(['analysis_case_id' => $analysisCaseId]);
        $entries = $statement->fetchAll();

        return array_map([$this, 'attachLines'], $entries);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function trialBalance(int $analysisCaseId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                jel.normalized_account_code AS code,
                MAX(jel.normalized_account_name) AS name,
                MAX(ac.account_type) AS account_type,
                ROUND(SUM(jel.debit_amount), 2) AS total_debit,
                ROUND(SUM(jel.credit_amount), 2) AS total_credit,
                ROUND(SUM(jel.debit_amount) - SUM(jel.credit_amount), 2) AS balance
             FROM journal_entry_lines jel
             INNER JOIN journal_entries je ON je.id = jel.journal_entry_id
             LEFT JOIN account_catalog ac ON ac.code = jel.normalized_account_code
             WHERE je.analysis_case_id = :analysis_case_id AND je.status IN ("posted", "reversed")
             GROUP BY jel.normalized_account_code
             ORDER BY jel.normalized_account_code ASC'
        );
        $statement->execute(['analysis_case_id' => $analysisCaseId]);

        return $statement->fetchAll();
    }

    /**
     * @param array<string, mixed> $entry
     * @return array<string, mixed>
     */
    private function attachLines(array $entry): array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                id,
                normalized_account_code,
                normalized_account_name,
                debit_amount,
                credit_amount,
                COALESCE(notes, "") AS notes
             FROM journal_entry_lines
             WHERE journal_entry_id = :journal_entry_id
             ORDER BY id ASC'
        );
        $statement->execute(['journal_entry_id' => $entry['id']]);
        $entry['lines'] = $statement->fetchAll();

        return $entry;
    }
}
