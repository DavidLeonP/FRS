<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class ReportVersionRepository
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
    public function listByAnalysisCase(int $analysisCaseId): array
    {
        if (!$this->hasTable('report_versions')) {
            return [];
        }

        $statement = $this->pdo->prepare(
            'SELECT id, analysis_case_id, report_type, version_label, status, storage_reference, generated_at, created_at
             FROM report_versions
             WHERE analysis_case_id = :analysis_case_id
             ORDER BY created_at DESC, id DESC'
        );
        $statement->execute(['analysis_case_id' => $analysisCaseId]);

        return $statement->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listRecent(int $limit = 20): array
    {
        if (!$this->hasTable('report_versions')) {
            return [];
        }

        $statement = $this->pdo->prepare(
            'SELECT rv.id, rv.analysis_case_id, rv.report_type, rv.version_label, rv.status,
                    rv.storage_reference, rv.generated_at, rv.created_at, ac.title, o.name AS organization_name
             FROM report_versions rv
             INNER JOIN analysis_cases ac ON ac.id = rv.analysis_case_id
             INNER JOIN organizations o ON o.id = ac.organization_id
             ORDER BY rv.created_at DESC, rv.id DESC
             LIMIT :limit_rows'
        );
        $statement->bindValue('limit_rows', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function create(int $analysisCaseId, array $payload): array
    {
        $this->ensureReportVersionsTable();

        $statement = $this->pdo->prepare(
            'INSERT INTO report_versions (
                analysis_case_id, report_type, version_label, status, storage_reference, generated_at
             ) VALUES (
                :analysis_case_id, :report_type, :version_label, :status, :storage_reference, CURRENT_TIMESTAMP
             )'
        );
        $statement->execute([
            'analysis_case_id' => $analysisCaseId,
            'report_type' => $payload['report_type'],
            'version_label' => $payload['version_label'],
            'status' => $payload['status'],
            'storage_reference' => $payload['storage_reference'],
        ]);

        return $this->find((int) $this->pdo->lastInsertId()) ?? [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $reportId): ?array
    {
        if (!$this->hasTable('report_versions')) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, analysis_case_id, report_type, version_label, status, storage_reference, generated_at, created_at
             FROM report_versions
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $reportId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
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

    private function ensureReportVersionsTable(): void
    {
        if ($this->hasTable('report_versions')) {
            return;
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS report_versions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                analysis_case_id BIGINT UNSIGNED NOT NULL,
                report_type VARCHAR(60) NOT NULL,
                version_label VARCHAR(40) NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT \'draft\',
                storage_reference VARCHAR(255) DEFAULT NULL,
                generated_at TIMESTAMP NULL DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_report_versions_analysis_case_id (analysis_case_id),
                CONSTRAINT fk_report_case
                    FOREIGN KEY (analysis_case_id) REFERENCES analysis_cases (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->tableAvailability['report_versions'] = true;
    }
}
