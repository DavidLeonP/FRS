<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Infrastructure\Persistence\StatementRepository;

final class StatementService
{
    private $repository;
    private $accountCatalog;

    public function __construct(StatementRepository $repository, AccountCatalogService $accountCatalog)
    {
        $this->repository = $repository;
        $this->accountCatalog = $accountCatalog;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByPeriod(int $periodId): array
    {
        return $this->repository->listByPeriod($periodId);
    }

    /**
     * @return array<string, mixed>
     */
    public function getById(int $statementId): array
    {
        $statement = $this->repository->find($statementId);

        if ($statement === null) {
            throw new \InvalidArgumentException('The requested statement does not exist.');
        }

        return $statement;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function create(int $periodId, array $payload, array $user): array
    {
        $statementType = trim((string) ($payload['statement_type'] ?? ''));
        $sourceType = trim((string) ($payload['source_type'] ?? 'manual'));
        $lines = isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : [];

        if (!in_array($statementType, ['balance_sheet', 'income_statement', 'cash_flow'], true)) {
            throw new \InvalidArgumentException('The statement type is not valid.');
        }

        if (!in_array($sourceType, ['manual', 'upload', 'integration'], true)) {
            throw new \InvalidArgumentException('The statement source type is not valid.');
        }

        if (count($lines) === 0) {
            throw new \InvalidArgumentException('A statement requires at least one line.');
        }

        $normalizedLines = [];
        $hasCompleteMapping = true;

        foreach ($lines as $index => $line) {
            $rawAccountName = trim((string) ($line['raw_account_name'] ?? ''));
            $amount = $line['amount'] ?? null;
            $signConvention = trim((string) ($line['sign_convention'] ?? 'positive'));
            $normalizedAccountCode = trim((string) ($line['normalized_account_code'] ?? ''));
            $normalizedAccountName = null;

            if ($rawAccountName === '') {
                throw new \InvalidArgumentException(sprintf('Statement line %d requires a raw account name.', $index + 1));
            }

            if (!is_numeric($amount)) {
                throw new \InvalidArgumentException(sprintf('Statement line %d requires a valid amount.', $index + 1));
            }

            if (!in_array($signConvention, ['positive', 'negative'], true)) {
                throw new \InvalidArgumentException(sprintf('Statement line %d has an invalid sign convention.', $index + 1));
            }

            if ($normalizedAccountCode !== '') {
                $account = $this->accountCatalog->findByCode($normalizedAccountCode);

                if ($account === null) {
                    throw new \InvalidArgumentException(sprintf(
                        'Statement line %d references an account code that does not exist in the catalog.',
                        $index + 1
                    ));
                }

                $normalizedAccountName = (string) ($account['name'] ?? '');
            } else {
                $hasCompleteMapping = false;
            }

            $normalizedLines[] = [
                'raw_account_code' => $this->nullableString($line, 'raw_account_code'),
                'raw_account_name' => $rawAccountName,
                'normalized_account_code' => $normalizedAccountCode !== '' ? $normalizedAccountCode : null,
                'normalized_account_name' => $normalizedAccountName,
                'account_group' => $this->nullableString($line, 'account_group'),
                'amount' => number_format((float) $amount, 2, '.', ''),
                'sign_convention' => $signConvention,
                'notes' => $this->nullableString($line, 'notes'),
            ];
        }

        return $this->repository->create($periodId, [
            'statement_type' => $statementType,
            'source_type' => $sourceType,
            'source_reference' => $this->nullableString($payload, 'source_reference'),
            'validation_status' => $hasCompleteMapping ? 'mapped' : 'draft',
            'created_by' => (string) ($user['username'] ?? 'system'),
        ], $normalizedLines);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function mapLines(int $statementId, array $payload): array
    {
        $lines = isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : [];

        if (count($lines) === 0) {
            throw new \InvalidArgumentException('At least one line mapping is required.');
        }

        $normalizedLines = [];
        $allMapped = true;

        foreach ($lines as $index => $line) {
            $lineId = isset($line['id']) ? (int) $line['id'] : 0;

            if ($lineId <= 0) {
                throw new \InvalidArgumentException(sprintf('Mapping row %d requires a valid line id.', $index + 1));
            }

            $normalizedAccountCode = trim((string) ($line['normalized_account_code'] ?? ''));
            $normalizedAccountName = null;

            if ($normalizedAccountCode !== '') {
                $account = $this->accountCatalog->findByCode($normalizedAccountCode);

                if ($account === null) {
                    throw new \InvalidArgumentException(sprintf('Mapping row %d references an unknown account code.', $index + 1));
                }

                $normalizedAccountName = (string) ($account['name'] ?? '');
            } else {
                $allMapped = false;
            }

            $normalizedLines[] = [
                'id' => $lineId,
                'normalized_account_code' => $normalizedAccountCode !== '' ? $normalizedAccountCode : null,
                'normalized_account_name' => $normalizedAccountName,
                'account_group' => $this->nullableString($line, 'account_group'),
                'notes' => $this->nullableString($line, 'notes'),
            ];
        }

        return $this->repository->mapLines($statementId, $normalizedLines, $allMapped ? 'mapped' : 'draft');
    }

    private function nullableString(array $payload, string $key)
    {
        $value = trim((string) ($payload[$key] ?? ''));

        return $value !== '' ? $value : null;
    }
}
