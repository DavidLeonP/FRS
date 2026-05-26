<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/src/';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

if (!function_exists('load_env_file')) {
    function load_env_file(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || strncmp($line, '#', 1) === 0 || strpos($line, '=') === false) {
                continue;
            }

            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            if ($key === '') {
                continue;
            }

            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv(sprintf('%s=%s', $key, $value));
        }
    }
}

if (!function_exists('app_env')) {
    function app_env(string $key, $default = null)
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        return $value === false || $value === null ? $default : $value;
    }
}

load_env_file(dirname(__DIR__) . '/.env');

$timezone = (string) app_env('APP_TIMEZONE', 'UTC');

if ($timezone !== '') {
    date_default_timezone_set($timezone);
}

$appConfig = require __DIR__ . '/config/app.php';
$authConfig = require __DIR__ . '/config/auth.php';
$databaseConfig = require __DIR__ . '/config/database.php';

return [
    'app' => $appConfig,
    'auth' => $authConfig,
    'database' => $databaseConfig,
];
