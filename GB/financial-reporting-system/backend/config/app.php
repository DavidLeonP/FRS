<?php

declare(strict_types=1);

return [
    'name' => app_env('APP_NAME', 'Financial Reporting System'),
    'env' => app_env('APP_ENV', 'local'),
    'debug' => filter_var(app_env('APP_DEBUG', true), FILTER_VALIDATE_BOOLEAN),
    'url' => app_env('APP_URL', 'http://127.0.0.1:8080'),
    'storage_path' => dirname(__DIR__) . '/storage',
];
