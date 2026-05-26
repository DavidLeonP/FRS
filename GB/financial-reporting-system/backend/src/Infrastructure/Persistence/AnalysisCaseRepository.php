<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class AnalysisCaseRepository
{
    private $pdo;
    private $tableAvailability = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $statement = $this->pdo->query($this->detailedSelectSql() . ' ORDER BY ac.id ASC');

        return $statement->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDetailed(int $analysisCaseId): ?array
    {
        $statement = $this->pdo->prepare($this->detailedSelectSql() . ' WHERE ac.id = :analysis_case_id LIMIT 1');
        $statement->execute(['analysis_case_id' => $analysisCaseId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsertSetup(array $payload): array
    {
        $this->ensureProfileTable();
        $this->pdo->beginTransaction();

        try {
            $analysisCaseId = isset($payload['analysis_case_id']) ? (int) $payload['analysis_case_id'] : 0;

            if ($analysisCaseId > 0) {
                $existing = $this->findBaseCase($analysisCaseId);

                if ($existing === null) {
                    throw new \RuntimeException('Analysis case not found.');
                }

                $organizationId = (int) $existing['organization_id'];
                $this->updateOrganization($organizationId, $payload);
                $this->updateAnalysisCase($analysisCaseId, $payload);
                $this->upsertProfile($analysisCaseId, $payload);
            } else {
                $organizationId = $this->createOrganization($payload);
                $analysisCaseId = $this->createAnalysisCase($organizationId, $payload);
                $this->upsertProfile($analysisCaseId, $payload);
            }

            $this->pdo->commit();

            return $this->findDetailed($analysisCaseId) ?? [];
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    private function detailedSelectSql(): string
    {
        if ($this->hasTable('analysis_case_profiles')) {
            return 'SELECT ac.id,
                           ac.organization_id,
                           ac.mode,
                           ac.title,
                           ac.objective,
                           ac.status,
                           ac.created_at,
                           o.name AS organization_name,
                           o.industry,
                           o.country,
                           o.currency,
                           p.reporting_standard,
                           p.scenario_owner,
                           p.scenario_version,
                           p.horizon_months,
                           p.benchmark_reference,
                           p.scope_notes
                    FROM analysis_cases ac
                    INNER JOIN organizations o ON o.id = ac.organization_id
                    LEFT JOIN analysis_case_profiles p ON p.analysis_case_id = ac.id';
        }

        return 'SELECT ac.id,
                       ac.organization_id,
                       ac.mode,
                       ac.title,
                       ac.objective,
                       ac.status,
                       ac.created_at,
                       o.name AS organization_name,
                       o.industry,
                       o.country,
                       o.currency,
                       NULL AS reporting_standard,
                       NULL AS scenario_owner,
                       NULL AS scenario_version,
                       NULL AS horizon_months,
                       NULL AS benchmark_reference,
                       NULL AS scope_notes
                FROM analysis_cases ac
                INNER JOIN organizations o ON o.id = ac.organization_id';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findBaseCase(int $analysisCaseId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, organization_id
             FROM analysis_cases
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $analysisCaseId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function updateOrganization(int $organizationId, array $payload): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE organizations
             SET name = :name,
                 industry = :industry,
                 country = :country,
                 currency = :currency
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $organizationId,
            'name' => $payload['entity_name'],
            'industry' => $payload['industry'] !== '' ? $payload['industry'] : null,
            'country' => $payload['country'] !== '' ? $payload['country'] : null,
            'currency' => $payload['currency'],
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function updateAnalysisCase(int $analysisCaseId, array $payload): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE analysis_cases
             SET mode = :mode,
                 title = :title,
                 objective = :objective
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $analysisCaseId,
            'mode' => $payload['operating_mode'],
            'title' => $payload['title'],
            'objective' => $payload['analysis_objective'] !== '' ? $payload['analysis_objective'] : null,
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function createOrganization(array $payload): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO organizations (name, industry, country, currency)
             VALUES (:name, :industry, :country, :currency)'
        );
        $statement->execute([
            'name' => $payload['entity_name'],
            'industry' => $payload['industry'] !== '' ? $payload['industry'] : null,
            'country' => $payload['country'] !== '' ? $payload['country'] : null,
            'currency' => $payload['currency'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function createAnalysisCase(int $organizationId, array $payload): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO analysis_cases (organization_id, mode, title, objective, status)
             VALUES (:organization_id, :mode, :title, :objective, :status)'
        );
        $statement->execute([
            'organization_id' => $organizationId,
            'mode' => $payload['operating_mode'],
            'title' => $payload['title'],
            'objective' => $payload['analysis_objective'] !== '' ? $payload['analysis_objective'] : null,
            'status' => 'draft',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function upsertProfile(int $analysisCaseId, array $payload): void
    {
        $existsStatement = $this->pdo->prepare(
            'SELECT id
             FROM analysis_case_profiles
             WHERE analysis_case_id = :analysis_case_id
             LIMIT 1'
        );
        $existsStatement->execute(['analysis_case_id' => $analysisCaseId]);
        $profileId = $existsStatement->fetchColumn();

        if ($profileId === false) {
            $statement = $this->pdo->prepare(
                'INSERT INTO analysis_case_profiles (
                    analysis_case_id, reporting_standard, scenario_owner, scenario_version,
                    horizon_months, benchmark_reference, scope_notes
                 ) VALUES (
                    :analysis_case_id, :reporting_standard, :scenario_owner, :scenario_version,
                    :horizon_months, :benchmark_reference, :scope_notes
                 )'
            );
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE analysis_case_profiles
                 SET reporting_standard = :reporting_standard,
                     scenario_owner = :scenario_owner,
                     scenario_version = :scenario_version,
                     horizon_months = :horizon_months,
                     benchmark_reference = :benchmark_reference,
                     scope_notes = :scope_notes,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE analysis_case_id = :analysis_case_id'
            );
        }

        $statement->execute([
            'analysis_case_id' => $analysisCaseId,
            'reporting_standard' => $payload['reporting_standard'] !== '' ? $payload['reporting_standard'] : null,
            'scenario_owner' => $payload['scenario_owner'] !== '' ? $payload['scenario_owner'] : null,
            'scenario_version' => $payload['scenario_version'] !== '' ? $payload['scenario_version'] : null,
            'horizon_months' => $payload['horizon_months'] > 0 ? $payload['horizon_months'] : null,
            'benchmark_reference' => $payload['benchmark_reference'] !== '' ? $payload['benchmark_reference'] : null,
            'scope_notes' => $payload['scope_notes'] !== '' ? $payload['scope_notes'] : null,
        ]);
    }

    private function hasTable(string $tableName): bool
    {
        if (array_key_exists($tableName, $this->tableAvailability)) {
            return $this->tableAvailability[$tableName];
        }

        $statement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table_name'
        );
        $statement->execute(['table_name' => $tableName]);

        $this->tableAvailability[$tableName] = (int) $statement->fetchColumn() > 0;

        return $this->tableAvailability[$tableName];
    }

    private function ensureProfileTable(): void
    {
        if ($this->hasTable('analysis_case_profiles')) {
            return;
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS analysis_case_profiles (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                analysis_case_id BIGINT UNSIGNED NOT NULL,
                reporting_standard VARCHAR(80) DEFAULT NULL,
                scenario_owner VARCHAR(120) DEFAULT NULL,
                scenario_version VARCHAR(60) DEFAULT NULL,
                horizon_months INT DEFAULT NULL,
                benchmark_reference VARCHAR(180) DEFAULT NULL,
                scope_notes TEXT DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uk_analysis_case_profiles_case_id (analysis_case_id),
                CONSTRAINT fk_analysis_case_profile_case
                    FOREIGN KEY (analysis_case_id) REFERENCES analysis_cases (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $this->tableAvailability['analysis_case_profiles'] = true;
    }
}
