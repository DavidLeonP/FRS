<?php

declare(strict_types=1);

function project_base_path(): string
{
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $basePath = str_replace('\\', '/', dirname($scriptName));

    if ($basePath === '/' || $basePath === '\\' || $basePath === '.') {
        return '';
    }

    return rtrim($basePath, '/');
}

header('Location: ' . project_base_path() . '/app/');
exit;
