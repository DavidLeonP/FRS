<?php

declare(strict_types=1);

use App\Application\Services\AccountCatalogService;
use App\Application\Services\AnalysisCaseService;
use App\Application\Services\AnalyticsService;
use App\Application\Services\AssumptionsService;
use App\Application\Services\FinancialDataService;
use App\Application\Services\JournalEntryService;
use App\Application\Services\MovementService;
use App\Application\Services\PeriodService;
use App\Application\Services\ReconciliationService;
use App\Application\Services\ReportDraftService;
use App\Application\Services\ReportService;
use App\Application\Services\ScenarioService;
use App\Application\Services\StatementService;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Auth\StaticUserProvider;
use App\Infrastructure\Persistence\AccountCatalogRepository;
use App\Infrastructure\Persistence\AnalysisCaseRepository;
use App\Infrastructure\Persistence\AssumptionsRepository;
use App\Infrastructure\Persistence\DatabaseInitializer;
use App\Infrastructure\Persistence\FinancialDataRepository;
use App\Infrastructure\Persistence\FindingRepository;
use App\Infrastructure\Persistence\JournalEntryRepository;
use App\Infrastructure\Persistence\MetricResultRepository;
use App\Infrastructure\Persistence\MovementRepository;
use App\Infrastructure\Persistence\PeriodRepository;
use App\Infrastructure\Persistence\PdoConnectionFactory;
use App\Infrastructure\Persistence\ReportDraftRepository;
use App\Infrastructure\Persistence\ReportVersionRepository;
use App\Infrastructure\Persistence\ScenarioRepository;
use App\Infrastructure\Persistence\StatementRepository;

function api_runtime_config(): array
{
    static $config = null;

    if ($config === null) {
        $config = require __DIR__ . '/bootstrap.php';
    }

    return $config;
}

function api_request(): Request
{
    static $request = null;

    if ($request === null) {
        api_runtime_config();
        $request = Request::fromGlobals();
    }

    return $request;
}

function api_is_debug_enabled(): bool
{
    $config = api_runtime_config();

    return !empty($config['app']['debug']);
}

function api_send_common_headers(array $allowedMethods): void
{
    $methods = $allowedMethods;
    $methods[] = 'OPTIONS';
    $methods = array_values(array_unique($methods));

    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Accept, Authorization, Content-Type, X-HTTP-Method-Override, X-Requested-With');
    header('Access-Control-Allow-Methods: ' . implode(', ', $methods));
    header('Access-Control-Max-Age: 86400');
}

function api_prepare_request(array $allowedMethods): void
{
    api_send_common_headers($allowedMethods);

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }

    if (!in_array($method, $allowedMethods, true)) {
        api_error('HTTP method not allowed for this endpoint.', 405, 'method_not_allowed');
    }
}

function api_response_payload(bool $success, string $message, $data = null, string $code = ''): array
{
    $payload = [
        'success' => $success,
        'status' => $success ? 'OK' : 'ERROR',
        'mensaje' => $message,
        'data' => $data,
    ];

    if (!$success) {
        $payload['error'] = [
            'code' => $code !== '' ? $code : 'request_error',
            'message' => $message,
        ];
    }

    return $payload;
}

function api_send_payload(array $payload, int $httpStatus = 200): void
{
    Response::json($payload, $httpStatus)->send();
    exit;
}

function api_success($data = null, string $message = 'Request completed successfully.', int $httpStatus = 200): void
{
    api_send_payload(api_response_payload(true, $message, $data), $httpStatus);
}

function api_error(string $message, int $httpStatus = 400, string $code = 'request_error', $data = null): void
{
    api_send_payload(api_response_payload(false, $message, $data, $code), $httpStatus);
}

function api_result($data = null, string $message = 'Request completed successfully.', int $httpStatus = 200): array
{
    return [
        '__api_result' => true,
        'data' => $data,
        'message' => $message,
        'http_status' => $httpStatus,
    ];
}

function api_query_param(string $name, $default = null)
{
    return $_GET[$name] ?? $default;
}

function api_required_int_query(string $name): int
{
    $value = api_query_param($name);

    if ($value === null || $value === '') {
        throw new InvalidArgumentException(sprintf('The query parameter "%s" is required.', $name));
    }

    $intValue = filter_var($value, FILTER_VALIDATE_INT);

    if ($intValue === false) {
        throw new InvalidArgumentException(sprintf('The query parameter "%s" must be a valid integer.', $name));
    }

    return (int) $intValue;
}

function api_request_body(): array
{
    return api_request()->body();
}

function api_resolve_auth_header(): string
{
    $request = api_request();
    $header = (string) ($request->header('authorization') ?? '');

    if ($header !== '') {
        return $header;
    }

    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        return (string) $_SERVER['HTTP_AUTHORIZATION'];
    }

    if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }

    if (!empty($_SERVER['PHP_AUTH_USER'])) {
        $password = isset($_SERVER['PHP_AUTH_PW']) ? (string) $_SERVER['PHP_AUTH_PW'] : '';

        return 'Basic ' . base64_encode((string) $_SERVER['PHP_AUTH_USER'] . ':' . $password);
    }

    return '';
}

function api_require_auth_user(): array
{
    static $user = null;

    if ($user !== null) {
        return $user;
    }

    $config = api_runtime_config();
    $header = api_resolve_auth_header();

    if ($header === '' || strncmp($header, 'Basic ', 6) !== 0) {
        header(sprintf('WWW-Authenticate: Basic realm="%s"', $config['auth']['realm']));
        header('Cache-Control: no-store');
        api_error('Valid Basic Authentication credentials are required.', 401, 'unauthorized');
    }

    $decoded = base64_decode(substr($header, 6), true);

    if ($decoded === false || strpos($decoded, ':') === false) {
        header(sprintf('WWW-Authenticate: Basic realm="%s"', $config['auth']['realm']));
        header('Cache-Control: no-store');
        api_error('Valid Basic Authentication credentials are required.', 401, 'unauthorized');
    }

    list($username, $password) = explode(':', $decoded, 2);

    $provider = new StaticUserProvider($config['auth']['bootstrap_users']);
    $user = $provider->validate($username, $password);

    if ($user === null) {
        header(sprintf('WWW-Authenticate: Basic realm="%s"', $config['auth']['realm']));
        header('Cache-Control: no-store');
        api_error('Valid Basic Authentication credentials are required.', 401, 'unauthorized');
    }

    return $user;
}

function api_services(): array
{
    static $services = null;

    if ($services !== null) {
        return $services;
    }

    $config = api_runtime_config();
    $pdo = (new PdoConnectionFactory())->create($config['database']);

    if (!empty($config['database']['auto_initialize'])) {
        (new DatabaseInitializer($pdo, $config['database']['schema_path']))->initialize();
    }

    $accountCatalogService = new AccountCatalogService(
        new AccountCatalogRepository($pdo)
    );
    $periodService = new PeriodService(
        new PeriodRepository($pdo)
    );
    $analysisCaseService = new AnalysisCaseService(
        new AnalysisCaseRepository($pdo)
    );
    $scenarioRepository = new ScenarioRepository($pdo);
    $scenarioService = new ScenarioService($scenarioRepository);
    $financialDataService = new FinancialDataService(
        new FinancialDataRepository($pdo)
    );
    $assumptionsService = new AssumptionsService(
        new AssumptionsRepository($pdo, $scenarioRepository)
    );
    $reportDraftService = new ReportDraftService(
        new ReportDraftRepository($pdo)
    );
    $statementService = new StatementService(
        new StatementRepository($pdo),
        $accountCatalogService
    );
    $analyticsService = new AnalyticsService(
        $financialDataService,
        $assumptionsService,
        $scenarioService
    );
    $reportService = new ReportService(
        $analyticsService,
        $reportDraftService,
        new ReportVersionRepository($pdo),
        new MetricResultRepository($pdo),
        new FindingRepository($pdo),
        $analysisCaseService
    );
    $journalEntryService = new JournalEntryService(
        new JournalEntryRepository($pdo),
        $accountCatalogService,
        $periodService
    );
    $movementService = new MovementService(
        new MovementRepository($pdo),
        $accountCatalogService,
        $periodService
    );
    $reconciliationService = new ReconciliationService(
        $movementService,
        $journalEntryService
    );

    $services = [
        'config' => $config,
        'pdo' => $pdo,
        'accountCatalog' => $accountCatalogService,
        'analysisCases' => $analysisCaseService,
        'analytics' => $analyticsService,
        'assumptions' => $assumptionsService,
        'financialData' => $financialDataService,
        'periods' => $periodService,
        'journalEntries' => $journalEntryService,
        'movements' => $movementService,
        'reconciliation' => $reconciliationService,
        'reportDrafts' => $reportDraftService,
        'reports' => $reportService,
        'scenarios' => $scenarioService,
        'statements' => $statementService,
    ];

    return $services;
}

function api_run(array $allowedMethods, callable $callback): void
{
    api_prepare_request($allowedMethods);

    try {
        $result = $callback();

        if (is_array($result) && !empty($result['__api_result'])) {
            api_success(
                $result['data'] ?? null,
                (string) ($result['message'] ?? 'Request completed successfully.'),
                (int) ($result['http_status'] ?? 200)
            );
        }

        if ($result !== null) {
            api_success($result);
        }
    } catch (InvalidArgumentException $exception) {
        api_error($exception->getMessage(), 422, 'validation_error');
    } catch (RuntimeException $exception) {
        api_error($exception->getMessage(), 409, 'conflict');
    } catch (Throwable $exception) {
        error_log($exception->__toString());

        $message = api_is_debug_enabled()
            ? $exception->getMessage()
            : 'An unexpected server error occurred.';

        $data = null;

        if (api_is_debug_enabled()) {
            $data = [
                'exception' => get_class($exception),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ];
        }

        api_error($message, 500, 'server_error', $data);
    }
}
