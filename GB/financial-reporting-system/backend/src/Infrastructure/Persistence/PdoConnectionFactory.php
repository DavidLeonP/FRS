<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

final class PdoConnectionFactory
{
    /**
     * @param array<string, mixed> $config
     */
    public function create(array $config): PDO
    {
        $driver = (string) ($config['driver'] ?? 'mysql');
        $database = (string) ($config['database'] ?? '');
        $charset = (string) ($config['charset'] ?? 'utf8mb4');
        $collation = (string) ($config['collation'] ?? 'utf8mb4_unicode_ci');
        $socket = trim((string) ($config['socket'] ?? ''));

        if ($socket !== '') {
            $dsn = sprintf(
                '%s:unix_socket=%s;dbname=%s;charset=%s',
                $driver,
                $socket,
                $database,
                $charset
            );
        } else {
            $dsn = sprintf(
                '%s:host=%s;port=%d;dbname=%s;charset=%s',
                $driver,
                $config['host'] ?? 'localhost',
                (int) ($config['port'] ?? 3306),
                $database,
                $charset
            );
        }

        return new PDO(
            $dsn,
            (string) ($config['username'] ?? ''),
            (string) ($config['password'] ?? ''),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => sprintf(
                    "SET NAMES %s COLLATE %s",
                    $charset,
                    $collation
                ),
            ]
        );
    }
}
