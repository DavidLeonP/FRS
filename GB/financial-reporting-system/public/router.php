<?php

declare(strict_types=1);

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$publicRoot = __DIR__;
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$basePath = str_replace('\\', '/', dirname($scriptName));
$basePath = ($basePath === '/' || $basePath === '\\' || $basePath === '.') ? '' : rtrim($basePath, '/');

function legacyApiCompatibilityPath(string $requestPath, string $requestMethod): ?string
{
    if ($requestPath === '/api/v1/health') {
        return '/api/system/health.php';
    }

    if ($requestPath === '/api/v1/auth/me') {
        return '/api/auth/me.php';
    }

    if ($requestPath === '/api/v1/analysis-cases') {
        return '/api/analysis-cases/get_all.php';
    }

    if ($requestPath === '/api/v1/account-catalog') {
        return $requestMethod === 'POST'
            ? '/api/account-catalog/upsert.php'
            : '/api/account-catalog/get_all.php';
    }

    if (preg_match('#^/api/v1/analysis-cases/([0-9]+)/periods$#', $requestPath, $matches)) {
        $_GET['analysis_case_id'] = $matches[1];
        return '/api/periods/get_all.php';
    }

    if (preg_match('#^/api/v1/analysis-cases/([0-9]+)/periods/ensure$#', $requestPath, $matches)) {
        $_GET['analysis_case_id'] = $matches[1];
        return '/api/periods/ensure.php';
    }

    if (preg_match('#^/api/v1/periods/([0-9]+)/close$#', $requestPath, $matches)) {
        $_GET['period_id'] = $matches[1];
        return '/api/periods/close.php';
    }

    if (preg_match('#^/api/v1/periods/([0-9]+)/reopen$#', $requestPath, $matches)) {
        $_GET['period_id'] = $matches[1];
        return '/api/periods/reopen.php';
    }

    if (preg_match('#^/api/v1/analysis-cases/([0-9]+)/journal-entries$#', $requestPath, $matches)) {
        $_GET['analysis_case_id'] = $matches[1];
        return $requestMethod === 'POST'
            ? '/api/journal-entries/upsert.php'
            : '/api/journal-entries/get_all.php';
    }

    if (preg_match('#^/api/v1/journal-entries/([0-9]+)$#', $requestPath, $matches)) {
        $_GET['entry_id'] = $matches[1];
        return '/api/journal-entries/get_by_id.php';
    }

    if (preg_match('#^/api/v1/journal-entries/([0-9]+)/approve$#', $requestPath, $matches)) {
        $_GET['entry_id'] = $matches[1];
        return '/api/journal-entries/approve.php';
    }

    if (preg_match('#^/api/v1/journal-entries/([0-9]+)/post$#', $requestPath, $matches)) {
        $_GET['entry_id'] = $matches[1];
        return '/api/journal-entries/post.php';
    }

    if (preg_match('#^/api/v1/journal-entries/([0-9]+)/cancel$#', $requestPath, $matches)) {
        $_GET['entry_id'] = $matches[1];
        return '/api/journal-entries/cancel.php';
    }

    if (preg_match('#^/api/v1/journal-entries/([0-9]+)/reverse$#', $requestPath, $matches)) {
        $_GET['entry_id'] = $matches[1];
        return '/api/journal-entries/reverse.php';
    }

    if (preg_match('#^/api/v1/analysis-cases/([0-9]+)/journal-book$#', $requestPath, $matches)) {
        $_GET['analysis_case_id'] = $matches[1];
        return '/api/journal-entries/journal_book.php';
    }

    if (preg_match('#^/api/v1/analysis-cases/([0-9]+)/trial-balance$#', $requestPath, $matches)) {
        $_GET['analysis_case_id'] = $matches[1];
        return '/api/journal-entries/trial_balance.php';
    }

    if (preg_match('#^/api/v1/analysis-cases/([0-9]+)/movements$#', $requestPath, $matches)) {
        $_GET['analysis_case_id'] = $matches[1];
        return $requestMethod === 'POST'
            ? '/api/movements/upsert.php'
            : '/api/movements/get_all.php';
    }

    if (preg_match('#^/api/v1/movements/([0-9]+)/approve$#', $requestPath, $matches)) {
        $_GET['movement_id'] = $matches[1];
        return '/api/movements/approve.php';
    }

    if (preg_match('#^/api/v1/movements/([0-9]+)/post$#', $requestPath, $matches)) {
        $_GET['movement_id'] = $matches[1];
        return '/api/movements/post.php';
    }

    if (preg_match('#^/api/v1/movements/([0-9]+)/cancel$#', $requestPath, $matches)) {
        $_GET['movement_id'] = $matches[1];
        return '/api/movements/cancel.php';
    }

    if (preg_match('#^/api/v1/movements/([0-9]+)/reverse$#', $requestPath, $matches)) {
        $_GET['movement_id'] = $matches[1];
        return '/api/movements/reverse.php';
    }

    return null;
}

if ($basePath !== '' && strncmp($requestPath, $basePath, strlen($basePath)) === 0) {
    $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
}

if ($requestPath === '/') {
    header('Location: ' . $basePath . '/app/');
    return true;
}

if (is_dir($publicRoot . $requestPath)) {
    $normalizedPath = rtrim($requestPath, '/');
    $indexHtml = $publicRoot . $normalizedPath . '/index.html';

    if (is_file($indexHtml)) {
        header('Location: ' . $basePath . $normalizedPath . '/index.html');
        return true;
    }
}

$file = realpath($publicRoot . $requestPath);

if ($file && strncmp($file, $publicRoot, strlen($publicRoot)) === 0 && is_file($file)) {
    return false;
}

if (strncmp($requestPath, '/api/v1/', 8) === 0) {
    $compatibilityPath = legacyApiCompatibilityPath($requestPath, $requestMethod);

    if ($compatibilityPath !== null) {
        require $publicRoot . $compatibilityPath;
        return true;
    }
}

if ($requestPath === '/api' || $requestPath === '/api/') {
    require $publicRoot . '/api/index.php';
    return true;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Not Found';

return true;
