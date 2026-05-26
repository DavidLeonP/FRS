<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Infrastructure\Persistence\AccountCatalogRepository;

final class AccountCatalogService
{
    private $repository;

    public function __construct(AccountCatalogRepository $repository)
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
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function create(array $payload): array
    {
        $required = ['code', 'name', 'account_type', 'statement_section'];

        foreach ($required as $field) {
            if (!array_key_exists($field, $payload) || trim((string) $payload[$field]) === '') {
                throw new \InvalidArgumentException(sprintf('The field "%s" is required.', $field));
            }
        }

        if ($this->repository->findByCode((string) $payload['code']) !== null) {
            throw new \InvalidArgumentException('An account with this code already exists.');
        }

        $account = [
            'code' => trim((string) $payload['code']),
            'name' => trim((string) $payload['name']),
            'account_type' => trim((string) $payload['account_type']),
            'statement_section' => trim((string) $payload['statement_section']),
            'allows_posting' => filter_var($payload['allows_posting'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'status' => 'active',
        ];

        return $this->repository->create($account);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        return $this->repository->findByCode($code);
    }
}
