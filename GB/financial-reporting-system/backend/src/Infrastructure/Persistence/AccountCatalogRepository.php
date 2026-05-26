<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class AccountCatalogRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $this->seedDefaultsIfEmpty();

        $statement = $this->pdo->query(
            'SELECT id, code, name, account_type, statement_section, allows_posting, status, created_at
             FROM account_catalog
             ORDER BY code ASC'
        );

        return $statement->fetchAll();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function create(array $payload): array
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO account_catalog (code, name, account_type, statement_section, allows_posting, status)
             VALUES (:code, :name, :account_type, :statement_section, :allows_posting, :status)'
        );

        $statement->execute([
            'code' => $payload['code'],
            'name' => $payload['name'],
            'account_type' => $payload['account_type'],
            'statement_section' => $payload['statement_section'],
            'allows_posting' => !empty($payload['allows_posting']) ? 1 : 0,
            'status' => $payload['status'] ?? 'active',
        ]);

        return $this->findById((int) $this->pdo->lastInsertId()) ?? [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, code, name, account_type, statement_section, allows_posting, status, created_at
             FROM account_catalog
             WHERE code = :code
             LIMIT 1'
        );
        $statement->execute(['code' => $code]);
        $result = $statement->fetch();

        return $result ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, code, name, account_type, statement_section, allows_posting, status, created_at
             FROM account_catalog
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $result = $statement->fetch();

        return $result ?: null;
    }

    private function seedDefaultsIfEmpty(): void
    {
        $count = (int) $this->pdo->query('SELECT COUNT(*) FROM account_catalog')->fetchColumn();

        if ($count > 0) {
            return;
        }

        $defaults = [
            ['110101', 'Caja General', 'asset', 'balance_sheet'],
            ['110102', 'Bancos', 'asset', 'balance_sheet'],
            ['110201', 'Cuentas por Cobrar Clientes', 'asset', 'balance_sheet'],
            ['120101', 'Inventarios', 'asset', 'balance_sheet'],
            ['210101', 'Cuentas por Pagar Proveedores', 'liability', 'balance_sheet'],
            ['210201', 'Obligaciones Financieras', 'liability', 'balance_sheet'],
            ['310101', 'Capital Social', 'equity', 'balance_sheet'],
            ['410101', 'Ingresos por Ventas', 'revenue', 'income_statement'],
            ['510101', 'Costo de Ventas', 'expense', 'income_statement'],
            ['520101', 'Gastos Administrativos', 'expense', 'income_statement'],
        ];

        $statement = $this->pdo->prepare(
            'INSERT INTO account_catalog (code, name, account_type, statement_section, allows_posting, status)
             VALUES (:code, :name, :account_type, :statement_section, 1, "active")'
        );

        foreach ($defaults as [$code, $name, $type, $section]) {
            $statement->execute([
                'code' => $code,
                'name' => $name,
                'account_type' => $type,
                'statement_section' => $section,
            ]);
        }
    }
}
