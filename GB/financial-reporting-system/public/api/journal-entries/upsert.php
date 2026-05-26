<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['POST'], function () {
    $user = api_require_auth_user();
    $services = api_services();
    $analysisCaseId = api_required_int_query('analysis_case_id');

    return api_result(
        $services['journalEntries']->create($analysisCaseId, api_request_body(), $user),
        'Journal entry created successfully.',
        201
    );
});
