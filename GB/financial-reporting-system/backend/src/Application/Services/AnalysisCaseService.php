<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Infrastructure\Persistence\AnalysisCaseRepository;

final class AnalysisCaseService
{
    private $repository;

    public function __construct(AnalysisCaseRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->repository->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function getById(int $analysisCaseId): array
    {
        $analysisCase = $this->repository->findDetailed($analysisCaseId);

        if ($analysisCase === null) {
            throw new \InvalidArgumentException('The requested analysis case does not exist.');
        }

        return $analysisCase;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsertSetup(array $payload): array
    {
        $entityName = trim((string) ($payload['entity_name'] ?? ''));
        $mode = trim((string) ($payload['operating_mode'] ?? ''));
        $currency = strtoupper(trim((string) ($payload['currency'] ?? 'USD')));

        if ($entityName === '') {
            throw new \InvalidArgumentException('The company or project name is required.');
        }

        if (!in_array($mode, ['company', 'project', 'continuous'], true)) {
            throw new \InvalidArgumentException('The operating mode is not valid.');
        }

        if ($currency === '') {
            throw new \InvalidArgumentException('The reporting currency is required.');
        }

        $horizonMonths = (int) ($payload['horizon_months'] ?? 0);
        if ($horizonMonths < 0) {
            throw new \InvalidArgumentException('The horizon must be zero or greater.');
        }

        $cleanPayload = [
            'analysis_case_id' => isset($payload['analysis_case_id']) ? (int) $payload['analysis_case_id'] : null,
            'entity_name' => $entityName,
            'industry' => trim((string) ($payload['industry'] ?? '')),
            'country' => trim((string) ($payload['country'] ?? '')),
            'currency' => $currency,
            'operating_mode' => $mode,
            'reporting_standard' => trim((string) ($payload['reporting_standard'] ?? '')),
            'scenario_owner' => trim((string) ($payload['scenario_owner'] ?? '')),
            'scenario_version' => trim((string) ($payload['scenario_version'] ?? '')),
            'horizon_months' => $horizonMonths,
            'benchmark_reference' => trim((string) ($payload['benchmark_reference'] ?? '')),
            'analysis_objective' => trim((string) ($payload['analysis_objective'] ?? '')),
            'scope_notes' => trim((string) ($payload['scope_notes'] ?? '')),
            'title' => $this->resolveTitle($entityName, $mode, (string) ($payload['scenario_version'] ?? '')),
        ];

        return $this->repository->upsertSetup($cleanPayload);
    }

    private function resolveTitle(string $entityName, string $mode, string $scenarioVersion): string
    {
        $modeTitle = ucfirst($mode);
        $version = trim($scenarioVersion);

        if ($version !== '') {
            return sprintf('%s - %s (%s)', $entityName, $modeTitle, $version);
        }

        return sprintf('%s - %s analysis', $entityName, $modeTitle);
    }
}
