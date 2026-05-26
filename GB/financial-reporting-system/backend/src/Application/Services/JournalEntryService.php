<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Infrastructure\Persistence\JournalEntryRepository;

final class JournalEntryService
{
    private $repository;
    private $accountCatalog;
    private $periods;

    public function __construct(
        JournalEntryRepository $repository,
        AccountCatalogService $accountCatalog,
        PeriodService $periods
    ) {
        $this->repository = $repository;
        $this->accountCatalog = $accountCatalog;
        $this->periods = $periods;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByAnalysisCase(int $analysisCaseId): array
    {
        return $this->repository->listByAnalysisCase($analysisCaseId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $entryId): ?array
    {
        return $this->repository->find($entryId);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function create(int $analysisCaseId, array $payload, array $user): array
    {
        $normalizedLines = $this->normalizeLines($payload['lines'] ?? []);
        $postingDate = trim((string) ($payload['posting_date'] ?? ''));

        $this->periods->assertOpenForDate($analysisCaseId, $postingDate);

        $entry = [
            'analysis_case_id' => $analysisCaseId,
            'entry_type' => 'journal',
            'status' => 'draft',
            'document_number' => trim((string) ($payload['document_number'] ?? '')),
            'reference' => trim((string) ($payload['reference'] ?? '')),
            'description' => trim((string) ($payload['description'] ?? '')),
            'document_date' => trim((string) ($payload['document_date'] ?? '')),
            'posting_date' => trim((string) ($payload['posting_date'] ?? '')),
            'currency' => trim((string) ($payload['currency'] ?? 'USD')),
            'lines' => $normalizedLines['lines'],
            'total_debit' => $normalizedLines['total_debit'],
            'total_credit' => $normalizedLines['total_credit'],
            'created_by' => $user['username'] ?? 'system',
        ];

        $this->validateEntry($entry);

        return $this->repository->create($entry);
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function approve(int $entryId, array $user): array
    {
        return $this->repository->approve($entryId, (string) ($user['username'] ?? 'system'));
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function cancel(int $entryId, array $user, string $reason): array
    {
        return $this->repository->cancel($entryId, (string) ($user['username'] ?? 'system'), trim($reason));
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function post(int $entryId, array $user): array
    {
        $entry = $this->repository->find($entryId);

        if ($entry === null) {
            throw new \RuntimeException('Journal entry not found.');
        }

        $this->validateEntry($entry);
        $this->periods->assertOpenForDate((int) $entry['analysis_case_id'], (string) $entry['posting_date']);

        return $this->repository->post($entryId, (string) ($user['username'] ?? 'system'));
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function reverse(int $entryId, array $user, string $reversalDate, string $reason): array
    {
        $entry = $this->repository->find($entryId);

        if ($entry === null) {
            throw new \RuntimeException('Journal entry not found.');
        }

        $this->periods->assertOpenForDate((int) $entry['analysis_case_id'], $reversalDate);

        return $this->repository->reverse(
            $entryId,
            (string) ($user['username'] ?? 'system'),
            trim($reversalDate),
            trim($reason)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function journalBook(int $analysisCaseId): array
    {
        return $this->repository->journalBook($analysisCaseId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function trialBalance(int $analysisCaseId): array
    {
        return $this->repository->trialBalance($analysisCaseId);
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     * @return array<string, mixed>
     */
    private function normalizeLines(array $lines): array
    {
        if ($lines === []) {
            throw new \InvalidArgumentException('At least two journal lines are required.');
        }

        $normalized = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($lines as $line) {
            $code = trim((string) ($line['normalized_account_code'] ?? ''));
            $account = $this->accountCatalog->findByCode($code);

            if ($code === '' || $account === null) {
                throw new \InvalidArgumentException(sprintf('Account code "%s" is not valid.', $code));
            }

            $debit = round((float) ($line['debit_amount'] ?? 0), 2);
            $credit = round((float) ($line['credit_amount'] ?? 0), 2);

            if ($debit < 0 || $credit < 0) {
                throw new \InvalidArgumentException('Debit and credit amounts must be zero or positive.');
            }

            if (($debit === 0.0 && $credit === 0.0) || ($debit > 0.0 && $credit > 0.0)) {
                throw new \InvalidArgumentException('Each journal line must have either debit or credit, but not both.');
            }

            $normalized[] = [
                'normalized_account_code' => $code,
                'normalized_account_name' => $account['name'],
                'debit_amount' => number_format($debit, 2, '.', ''),
                'credit_amount' => number_format($credit, 2, '.', ''),
                'notes' => trim((string) ($line['notes'] ?? '')),
            ];

            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        return [
            'lines' => $normalized,
            'total_debit' => number_format(round($totalDebit, 2), 2, '.', ''),
            'total_credit' => number_format(round($totalCredit, 2), 2, '.', ''),
        ];
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function validateEntry(array $entry): void
    {
        $required = ['description', 'document_date', 'posting_date', 'lines'];

        foreach ($required as $field) {
            if (!array_key_exists($field, $entry) || $entry[$field] === '' || $entry[$field] === []) {
                throw new \InvalidArgumentException(sprintf('The field "%s" is required.', $field));
            }
        }

        if (!is_array($entry['lines']) || count($entry['lines']) < 2) {
            throw new \InvalidArgumentException('A journal entry requires at least two lines.');
        }

        $debit = round((float) $entry['total_debit'], 2);
        $credit = round((float) $entry['total_credit'], 2);

        if ($debit <= 0.0 || $credit <= 0.0) {
            throw new \InvalidArgumentException('Journal entry totals must be greater than zero.');
        }

        if (abs($debit - $credit) > 0.0001) {
            throw new \InvalidArgumentException('The journal entry is not balanced.');
        }
    }
}
