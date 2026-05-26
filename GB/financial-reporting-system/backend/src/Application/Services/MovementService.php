<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Infrastructure\Persistence\MovementRepository;

final class MovementService
{
    private $repository;
    private $accountCatalog;
    private $periods;

    public function __construct(
        MovementRepository $repository,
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
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function create(int $analysisCaseId, array $payload, array $user): array
    {
        $movement = $this->normalizePayload($analysisCaseId, $payload, $user);
        $this->validatePayload($movement);
        $this->periods->assertOpenForDate($analysisCaseId, (string) $movement['posting_date']);

        return $this->repository->create($movement);
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function approve(int $movementId, array $user): array
    {
        return $this->repository->approve($movementId, (string) ($user['username'] ?? 'system'));
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function post(int $movementId, array $user): array
    {
        $movement = $this->repository->find($movementId);

        if ($movement === null) {
            throw new \RuntimeException('Movement not found.');
        }

        $this->periods->assertOpenForDate((int) $movement['analysis_case_id'], (string) $movement['posting_date']);

        return $this->repository->post($movementId, (string) ($user['username'] ?? 'system'));
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function cancel(int $movementId, array $user, string $reason): array
    {
        return $this->repository->cancel($movementId, (string) ($user['username'] ?? 'system'), trim($reason));
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function reverse(int $movementId, array $user, string $reversalDate, string $reason): array
    {
        $movement = $this->repository->find($movementId);

        if ($movement === null) {
            throw new \RuntimeException('Movement not found.');
        }

        $this->periods->assertOpenForDate((int) $movement['analysis_case_id'], $reversalDate);

        return $this->repository->reverse(
            $movementId,
            (string) ($user['username'] ?? 'system'),
            trim($reversalDate),
            trim($reason)
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function validatePayload(array $payload): void
    {
        $required = ['movement_type', 'document_number', 'document_date', 'posting_date', 'lines'];

        foreach ($required as $field) {
            if (!array_key_exists($field, $payload) || $payload[$field] === '' || $payload[$field] === null) {
                throw new \InvalidArgumentException(sprintf('The field "%s" is required.', $field));
            }
        }

        if (!is_array($payload['lines']) || $payload['lines'] === []) {
            throw new \InvalidArgumentException('At least one movement line is required.');
        }

        foreach ($payload['lines'] as $line) {
            $debit = round((float) ($line['debit_amount'] ?? 0), 2);
            $credit = round((float) ($line['credit_amount'] ?? 0), 2);

            if ($debit < 0 || $credit < 0) {
                throw new \InvalidArgumentException('Movement line amounts must be zero or positive.');
            }

            if (($debit === 0.0 && $credit === 0.0) || ($debit > 0.0 && $credit > 0.0)) {
                throw new \InvalidArgumentException('Each movement line must contain either debit or credit.');
            }
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    private function normalizePayload(int $analysisCaseId, array $payload, array $user): array
    {
        $normalizedLines = [];

        foreach (($payload['lines'] ?? []) as $line) {
            $code = trim((string) ($line['normalized_account_code'] ?? ''));
            $account = $this->accountCatalog->findByCode($code);

            if ($code === '' || $account === null) {
                throw new \InvalidArgumentException(sprintf('Account code "%s" is not valid.', $code));
            }

            $normalizedLines[] = [
                'normalized_account_code' => $code,
                'normalized_account_name' => $account['name'],
                'debit_amount' => number_format(round((float) ($line['debit_amount'] ?? 0), 2), 2, '.', ''),
                'credit_amount' => number_format(round((float) ($line['credit_amount'] ?? 0), 2), 2, '.', ''),
                'notes' => trim((string) ($line['notes'] ?? '')),
            ];
        }

        return [
            'analysis_case_id' => $analysisCaseId,
            'movement_type' => trim((string) ($payload['movement_type'] ?? '')),
            'movement_status' => 'draft',
            'document_number' => trim((string) ($payload['document_number'] ?? '')),
            'document_date' => trim((string) ($payload['document_date'] ?? '')),
            'posting_date' => trim((string) ($payload['posting_date'] ?? '')),
            'currency' => trim((string) ($payload['currency'] ?? 'USD')),
            'counterparty_name' => trim((string) ($payload['counterparty_name'] ?? '')),
            'source_type' => 'manual',
            'lines' => $normalizedLines,
            'created_by' => $user['username'] ?? 'system',
        ];
    }
}
