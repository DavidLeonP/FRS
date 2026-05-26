<?php

declare(strict_types=1);

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function loadEnvFile(string $path): array
{
    $values = [];

    if (!is_file($path)) {
        return $values;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($lines === false) {
        return $values;
    }

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || strncmp($line, '#', 1) === 0 || strpos($line, '=') === false) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $values[trim($key)] = trim($value);
    }

    return $values;
}

function boolLabel(bool $value): string
{
    return $value ? 'YES' : 'NO';
}

function masked(string $value): string
{
    if ($value === '') {
        return '(empty)';
    }

    if (strlen($value) <= 4) {
        return str_repeat('*', strlen($value));
    }

    return substr($value, 0, 2) . str_repeat('*', max(strlen($value) - 4, 1)) . substr($value, -2);
}

$projectRoot = __DIR__;
$envPath = $projectRoot . '/.env';
$backendBootstrap = $projectRoot . '/backend/bootstrap.php';
$schemaPath = $projectRoot . '/database/schema.sql';
$publicApiIndex = $projectRoot . '/public/api/index.php';
$publicAppIndex = $projectRoot . '/public/app/index.html';

$env = loadEnvFile($envPath);
$dbHost = $env['DB_HOST'] ?? 'localhost';
$dbPort = $env['DB_PORT'] ?? '3306';
$dbSocket = $env['DB_SOCKET'] ?? '';
$dbName = $env['DB_NAME'] ?? '';
$dbUser = $env['DB_USER'] ?? '';
$dbPassword = $env['DB_PASSWORD'] ?? '';
$dbCharset = $env['DB_CHARSET'] ?? 'utf8mb4';
$dbCollation = $env['DB_COLLATION'] ?? 'utf8mb4_unicode_ci';

$diagnostics = [];
$diagnostics[] = ['PHP version', PHP_VERSION];
$diagnostics[] = ['PDO loaded', boolLabel(extension_loaded('pdo'))];
$diagnostics[] = ['pdo_mysql loaded', boolLabel(extension_loaded('pdo_mysql'))];
$diagnostics[] = ['Project root', $projectRoot];
$diagnostics[] = ['.env exists', boolLabel(is_file($envPath))];
$diagnostics[] = ['backend/bootstrap.php exists', boolLabel(is_file($backendBootstrap))];
$diagnostics[] = ['database/schema.sql exists', boolLabel(is_file($schemaPath))];
$diagnostics[] = ['public/api/index.php exists', boolLabel(is_file($publicApiIndex))];
$diagnostics[] = ['public/app/index.html exists', boolLabel(is_file($publicAppIndex))];
$diagnostics[] = ['APP_URL', $env['APP_URL'] ?? '(missing)'];
$diagnostics[] = ['DB_HOST', $dbHost];
$diagnostics[] = ['DB_PORT', $dbPort];
$diagnostics[] = ['DB_SOCKET', $dbSocket !== '' ? $dbSocket : '(empty)'];
$diagnostics[] = ['DB_NAME', $dbName !== '' ? $dbName : '(missing)'];
$diagnostics[] = ['DB_USER', $dbUser !== '' ? $dbUser : '(missing)'];
$diagnostics[] = ['DB_PASSWORD', masked($dbPassword)];
$diagnostics[] = ['DB_CHARSET', $dbCharset];
$diagnostics[] = ['DB_COLLATION', $dbCollation];

$dbStatus = 'NOT TESTED';
$dbError = '';

if (extension_loaded('pdo') && extension_loaded('pdo_mysql')) {
    try {
        if ($dbSocket !== '') {
            $dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', $dbSocket, $dbName, $dbCharset);
        } else {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $dbHost, $dbPort, $dbName, $dbCharset);
        }

        $pdo = new PDO(
            $dsn,
            $dbUser,
            $dbPassword,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => sprintf('SET NAMES %s COLLATE %s', $dbCharset, $dbCollation),
            ]
        );

        $serverVersion = $pdo->query('SELECT VERSION() AS version')->fetch();
        $currentDb = $pdo->query('SELECT DATABASE() AS db_name')->fetch();

        $dbStatus = 'CONNECTED';
        $diagnostics[] = ['Database server version', $serverVersion['version'] ?? '(unknown)'];
        $diagnostics[] = ['Current database', $currentDb['db_name'] ?? '(unknown)'];
    } catch (Throwable $exception) {
        $dbStatus = 'FAILED';
        $dbError = $exception->getMessage();
    }
}

http_response_code(200);
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Project Diagnostics</title>
    <style>
      body { font-family: Arial, Helvetica, sans-serif; margin: 24px; background: #f8fafc; color: #0f172a; }
      h1, h2 { margin-bottom: 12px; }
      table { width: 100%; border-collapse: collapse; background: #fff; }
      th, td { padding: 10px 12px; border: 1px solid #cbd5e1; text-align: left; vertical-align: top; }
      th { background: #e2e8f0; width: 260px; }
      .ok { color: #166534; font-weight: 700; }
      .error { color: #b91c1c; font-weight: 700; }
      pre { background: #0f172a; color: #e2e8f0; padding: 16px; border-radius: 8px; overflow: auto; }
      .note { margin-top: 16px; padding: 12px; background: #fff7ed; border: 1px solid #fdba74; }
    </style>
  </head>
  <body>
    <h1>Project Diagnostics</h1>
    <p>Use this page to verify runtime, paths, environment, and database connectivity independently from the main application router.</p>

    <h2>System Checks</h2>
    <table>
      <tbody>
        <?php foreach ($diagnostics as [$label, $value]): ?>
          <tr>
            <th><?php echo h($label); ?></th>
            <td><?php echo h($value); ?></td>
          </tr>
        <?php endforeach; ?>
        <tr>
          <th>Database connection</th>
          <td class="<?php echo $dbStatus === 'CONNECTED' ? 'ok' : 'error'; ?>">
            <?php echo h($dbStatus); ?>
          </td>
        </tr>
      </tbody>
    </table>

    <?php if ($dbError !== ''): ?>
      <h2>Database Error</h2>
      <pre><?php echo h($dbError); ?></pre>
    <?php endif; ?>

    <div class="note">
      <strong>Important:</strong> this page does not validate Apache rewrite rules. It only confirms whether the project files, environment file, PHP runtime, and MariaDB connection are working.
    </div>
  </body>
</html>
