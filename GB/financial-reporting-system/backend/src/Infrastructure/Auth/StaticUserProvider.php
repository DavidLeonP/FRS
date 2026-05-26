<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

final class StaticUserProvider
{
    /**
     * @param array<int, array<string, mixed>> $users
     */
    private $users;

    public function __construct(array $users)
    {
        $this->users = $users;
    }

    public function validate(string $username, string $password): ?array
    {
        foreach ($this->users as $user) {
            if (($user['username'] ?? null) !== $username) {
                continue;
            }

            if (!password_verify($password, (string) ($user['password_hash'] ?? ''))) {
                return null;
            }

            return [
                'username' => $user['username'],
                'full_name' => $user['full_name'] ?? $user['username'],
                'roles' => $user['roles'] ?? [],
            ];
        }

        return null;
    }
}
