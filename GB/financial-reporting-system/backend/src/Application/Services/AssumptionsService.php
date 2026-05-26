<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Infrastructure\Persistence\AssumptionsRepository;

final class AssumptionsService
{
    private $repository;

    public function __construct(AssumptionsRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return array<string, mixed>
     */
    public function getByAnalysisCaseId(int $analysisCaseId): array
    {
        $assumptions = $this->repository->findByAnalysisCaseId($analysisCaseId);

        if ($assumptions === null) {
            return [];
        }

        return $assumptions;
    }

    /**
     * @return array<string, mixed>
     */
    public function getByScenarioId(int $scenarioId): array
    {
        $assumptions = $this->repository->findByScenarioId($scenarioId);

        if ($assumptions === null) {
            return [];
        }

        return $assumptions;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsert(int $analysisCaseId, array $payload): array
    {
        $cleanPayload = $this->normalizePayload($payload);

        return $this->repository->upsert($analysisCaseId, $cleanPayload);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsertForScenario(int $scenarioId, array $payload): array
    {
        $cleanPayload = $this->normalizePayload($payload);

        return $this->repository->upsertForScenario($scenarioId, $cleanPayload);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function normalizePayload(array $payload): array
    {
        $forecastHorizon = trim((string) ($payload['forecast_horizon'] ?? '12-months'));

        if (!in_array($forecastHorizon, ['12-months', '24-months', '36-months'], true)) {
            throw new \InvalidArgumentException('The forecast horizon is not valid.');
        }

        $cleanPayload = [
            'forecast_horizon' => $forecastHorizon,
            'base_sales' => $this->normalizeDecimal($payload['base_sales'] ?? 0),
            'growth_rate' => $this->normalizeDecimal($payload['growth_rate'] ?? 0),
            'variable_cost_rate' => $this->normalizeDecimal($payload['variable_cost_rate'] ?? 0),
            'fixed_costs' => $this->normalizeDecimal($payload['fixed_costs'] ?? 0),
            'collection_days' => $this->normalizeInteger($payload['collection_days'] ?? 30),
            'payment_days' => $this->normalizeInteger($payload['payment_days'] ?? 30),
            'inventory_days' => $this->normalizeInteger($payload['inventory_days'] ?? 0),
            'capex_plan' => $this->normalizeDecimal($payload['capex_plan'] ?? 0),
            'debt_amount' => $this->normalizeDecimal($payload['debt_amount'] ?? 0),
            'interest_rate' => $this->normalizeDecimal($payload['interest_rate'] ?? 0),
            'debt_term_months' => $this->normalizeInteger($payload['debt_term_months'] ?? 0),
            'tax_rate' => $this->normalizeDecimal($payload['tax_rate'] ?? 0),
            'dividend_policy' => $this->normalizeDecimal($payload['dividend_policy'] ?? 0),
            'minimum_cash_threshold' => $this->normalizeDecimal($payload['minimum_cash_threshold'] ?? 0),
            'discount_rate' => $this->normalizeDecimal($payload['discount_rate'] ?? 0),
            'sales_notes' => $this->nullableString($payload, 'sales_notes'),
            'financing_notes' => $this->nullableString($payload, 'financing_notes'),
            'benchmark_notes' => $this->nullableString($payload, 'benchmark_notes'),
            'scenario_conservative' => !empty($payload['scenario_conservative']) ? 1 : 0,
            'scenario_base' => !empty($payload['scenario_base']) ? 1 : 0,
            'scenario_optimistic' => !empty($payload['scenario_optimistic']) ? 1 : 0,
            'seed_from_history' => !empty($payload['seed_from_history']) ? 1 : 0,
        ];
        
        return $cleanPayload;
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
            throw new \InvalidArgumentException('One of the numeric assumption values is not valid.');
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function normalizeInteger($value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new \InvalidArgumentException('One of the integer assumption values is not valid.');
        }

        return (int) $value;
    }

    private function nullableString(array $payload, string $key)
    {
        $value = trim((string) ($payload[$key] ?? ''));

        return $value !== '' ? $value : null;
    }
}
