<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['POST'], function () {
    api_require_auth_user();
    $services = api_services();
    $analysisCaseId = api_required_int_query('analysis_case_id');
    $body = api_request_body();

    return api_result(
        $services['periods']->ensurePeriodForDate($analysisCaseId, (string) ($body['date'] ?? '')),
        'Reporting period ensured successfully.',
        201
    );
});
