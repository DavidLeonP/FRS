<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Infrastructure\Persistence\PeriodRepository;

final class PeriodService
{
    private $repository;

    public function __construct(PeriodRepository $repository)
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
    public function ensurePeriodForDate(int $analysisCaseId, string $date): array
    {
        $date = trim($date);

        if ($date === '') {
            throw new \InvalidArgumentException('A valid date is required to resolve a period.');
        }

        $timestamp = strtotime($date);

        if ($timestamp === false) {
            throw new \InvalidArgumentException('The provided date is not valid.');
        }

        return $this->repository->ensureMonthlyPeriod($analysisCaseId, date('Y-m-d', $timestamp));
    }

    public function assertOpenForDate(int $analysisCaseId, string $date): void
    {
        $period = $this->ensurePeriodForDate($analysisCaseId, $date);

        if (($period['status'] ?? 'open') !== 'open') {
            throw new \RuntimeException(sprintf(
                'The posting date belongs to the closed period %s.',
                $period['period_label'] ?? 'unknown'
            ));
        }
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function close(int $periodId, array $user): array
    {
        return $this->repository->close($periodId, (string) ($user['username'] ?? 'system'));
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function reopen(int $periodId, array $user): array
    {
        return $this->repository->reopen($periodId, (string) ($user['username'] ?? 'system'));
    }
}
