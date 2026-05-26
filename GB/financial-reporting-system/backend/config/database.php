<?php

declare(strict_types=1);

return [
    'driver' => 'mysql',
    'host' => app_env('DB_HOST', 'localhost'),
    'port' => (int) app_env('DB_PORT', 3306),
    'socket' => app_env('DB_SOCKET', ''),
    'database' => app_env('DB_NAME', 'financial_reporting'),
    'username' => app_env('DB_USER', 'root'),
    'password' => app_env('DB_PASSWORD', ''),
    'charset' => app_env('DB_CHARSET', 'utf8mb4'),
    'collation' => app_env('DB_COLLATION', 'utf8mb4_unicode_ci'),
    'auto_initialize' => filter_var(
        app_env('DB_AUTO_INITIALIZE', app_env('APP_ENV', 'local') === 'production' ? 'false' : 'true'),
        FILTER_VALIDATE_BOOLEAN
    ),
    'schema_path' => dirname(__DIR__, 2) . '/database/schema.sql',
];
