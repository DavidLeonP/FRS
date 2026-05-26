<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Infrastructure\Persistence\ScenarioRepository;

final class ScenarioService
{
    private $repository;

    public function __construct(ScenarioRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByAnalysisCase(int $analysisCaseId): array
    {
        return $this->repository->listByAnalysisCase($analysisCaseId);
    }

    /**
     * @return array<string, mixed>
     */
    public function getById(int $scenarioId): array
    {
        $scenario = $this->repository->find($scenarioId);

        if ($scenario === null) {
            throw new \InvalidArgumentException('The requested scenario does not exist.');
        }

        return $scenario;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function create(int $analysisCaseId, array $payload, array $user): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        $scenarioType = trim((string) ($payload['scenario_type'] ?? 'custom'));
        $timeHorizonMonths = (int) ($payload['time_horizon_months'] ?? 12);
        $cloneFromScenarioId = isset($payload['clone_from_scenario_id']) ? (int) $payload['clone_from_scenario_id'] : null;

        if ($name === '') {
            throw new \InvalidArgumentException('The scenario name is required.');
        }

        if (!in_array($scenarioType, ['conservative', 'base', 'optimistic', 'custom'], true)) {
            throw new \InvalidArgumentException('The scenario type is not valid.');
        }

        if ($timeHorizonMonths <= 0) {
            throw new \InvalidArgumentException('The scenario horizon must be greater than zero.');
        }

        return $this->repository->create($analysisCaseId, [
            'name' => $name,
            'scenario_type' => $scenarioType,
            'time_horizon_months' => $timeHorizonMonths,
            'parent_scenario_id' => $cloneFromScenarioId,
            'clone_from_scenario_id' => $cloneFromScenarioId,
            'is_baseline' => !empty($payload['is_baseline']) ? 1 : 0,
            'created_by' => (string) ($user['username'] ?? 'system'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function ensureBaselineScenario(int $analysisCaseId): array
    {
        return $this->repository->ensureBaselineScenario($analysisCaseId);
    }
}
