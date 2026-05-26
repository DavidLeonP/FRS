<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Infrastructure\Persistence\FinancialDataRepository;

final class FinancialDataService
{
    private $repository;

    public function __construct(FinancialDataRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return array<string, mixed>
     */
    public function getByAnalysisCaseId(int $analysisCaseId): array
    {
        $financialData = $this->repository->findByAnalysisCaseId($analysisCaseId);

        if ($financialData === null) {
            return [];
        }

        return $financialData;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsert(int $analysisCaseId, array $payload): array
    {
        $financialBase = trim((string) ($payload['financial_base'] ?? 'statements'));
        $periodicity = trim((string) ($payload['periodicity'] ?? 'yearly'));
        $historicalPeriods = (int) ($payload['historical_periods'] ?? 0);

        if (!in_array($financialBase, ['statements', 'movements', 'hybrid'], true)) {
            throw new \InvalidArgumentException('The financial base is not valid.');
        }

        if (!in_array($periodicity, ['monthly', 'quarterly', 'yearly'], true)) {
            throw new \InvalidArgumentException('The periodicity is not valid.');
        }

        if ($historicalPeriods < 1) {
            throw new \InvalidArgumentException('Historical periods must be at least 1.');
        }

        $numericFields = [
            'current_assets',
            'non_current_assets',
            'current_liabilities',
            'non_current_liabilities',
            'equity',
            'revenue',
            'cost_of_sales',
            'operating_expenses',
            'financing_cost',
            'net_income',
            'operating_cash_flow',
            'financing_cash_flow',
        ];

        $booleanFields = [
            'validated_balance_equation',
            'validated_subtotals',
            'validated_duplicates',
            'validated_negative_values',
            'validated_mapping_ready',
            'validated_reconciliation_needed',
        ];

        $cleanPayload = [
            'financial_base' => $financialBase,
            'periodicity' => $periodicity,
            'historical_periods' => $historicalPeriods,
            'cutoff_date' => $this->normalizeDate((string) ($payload['cutoff_date'] ?? '')),
            'primary_period_label' => $this->nullableString($payload, 'primary_period_label'),
            'comparison_period_label' => $this->nullableString($payload, 'comparison_period_label'),
            'source_notes' => $this->nullableString($payload, 'source_notes'),
            'balance_sheet_file_name' => $this->nullableString($payload, 'balance_sheet_file_name'),
            'income_statement_file_name' => $this->nullableString($payload, 'income_statement_file_name'),
            'cash_flow_file_name' => $this->nullableString($payload, 'cash_flow_file_name'),
            'notes_support_file_name' => $this->nullableString($payload, 'notes_support_file_name'),
        ];

        foreach ($numericFields as $field) {
            $cleanPayload[$field] = $this->normalizeDecimal($payload[$field] ?? 0);
        }

        foreach ($booleanFields as $field) {
            $cleanPayload[$field] = !empty($payload[$field]) ? 1 : 0;
        }

        return $this->repository->upsert($analysisCaseId, $cleanPayload);
    }

    private function normalizeDate(string $value)
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $timestamp = strtotime($value);

        if ($timestamp === false) {
            throw new \InvalidArgumentException('The cutoff date is not valid.');
        }

        return date('Y-m-d', $timestamp);
    }

    private function nullableString(array $payload, string $key)
    {
        $value = trim((string) ($payload[$key] ?? ''));

        return $value !== '' ? $value : null;
    }

    /**
     * @return string
     */
    private function normalizeDecimal($value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        if (!is_numeric($value)) {
            throw new \InvalidArgumentException(sprintf('The numeric field "%s" is not valid.', (string) $value));
        }

        return number_format((float) $value, 2, '.', '');
    }
}
