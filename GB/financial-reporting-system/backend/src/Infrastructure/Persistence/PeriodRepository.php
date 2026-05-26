<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class PeriodRepository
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
            'SELECT id, analysis_case_id, period_label, start_date, end_date, period_type, is_historical,
                    status, closed_by, closed_at, reopened_by, reopened_at
             FROM reporting_periods
             WHERE analysis_case_id = :analysis_case_id
             ORDER BY start_date DESC, id DESC'
        );
        $statement->execute(['analysis_case_id' => $analysisCaseId]);

        return $statement->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $periodId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, analysis_case_id, period_label, start_date, end_date, period_type, is_historical,
                    status, closed_by, closed_at, reopened_by, reopened_at
             FROM reporting_periods
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $periodId]);
        $period = $statement->fetch();

        return $period ?: null;
    }

    /**
     * @return array<string, mixed>
     */
    public function ensureMonthlyPeriod(int $analysisCaseId, string $date): array
    {
        $start = date('Y-m-01', strtotime($date));
        $end = date('Y-m-t', strtotime($date));
        $label = date('Y-m', strtotime($date));

        $statement = $this->pdo->prepare(
            'SELECT id, analysis_case_id, period_label, start_date, end_date, period_type, is_historical,
                    status, closed_by, closed_at, reopened_by, reopened_at
             FROM reporting_periods
             WHERE analysis_case_id = :analysis_case_id
               AND start_date = :start_date
               AND end_date = :end_date
             LIMIT 1'
        );
        $statement->execute([
            'analysis_case_id' => $analysisCaseId,
            'start_date' => $start,
            'end_date' => $end,
        ]);
        $period = $statement->fetch();

        if ($period) {
            return $period;
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO reporting_periods (
                analysis_case_id, period_label, start_date, end_date, period_type, is_historical, status
             ) VALUES (
                :analysis_case_id, :period_label, :start_date, :end_date, :period_type, :is_historical, :status
             )'
        );
        $insert->execute([
            'analysis_case_id' => $analysisCaseId,
            'period_label' => $label,
            'start_date' => $start,
            'end_date' => $end,
            'period_type' => 'monthly',
            'is_historical' => 1,
            'status' => 'open',
        ]);

        return $this->find((int) $this->pdo->lastInsertId()) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function close(int $periodId, string $username): array
    {
        $statement = $this->pdo->prepare(
            'UPDATE reporting_periods
             SET status = "closed", closed_by = :closed_by, closed_at = CURRENT_TIMESTAMP
             WHERE id = :id AND status = "open"'
        );
        $statement->execute([
            'id' => $periodId,
            'closed_by' => $username,
        ]);

        if ($statement->rowCount() === 0) {
            throw new \RuntimeException('Only open periods can be closed.');
        }

        return $this->find($periodId) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function reopen(int $periodId, string $username): array
    {
        $statement = $this->pdo->prepare(
            'UPDATE reporting_periods
             SET status = "open", reopened_by = :reopened_by, reopened_at = CURRENT_TIMESTAMP
             WHERE id = :id AND status = "closed"'
        );
        $statement->execute([
            'id' => $periodId,
            'reopened_by' => $username,
        ]);

        if ($statement->rowCount() === 0) {
            throw new \RuntimeException('Only closed periods can be reopened.');
        }

        return $this->find($periodId) ?? [];
    }
}
