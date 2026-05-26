<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['GET'], function () {
    api_require_auth_user();
    $services = api_services();
    $analysisCaseId = api_required_int_query('analysis_case_id');
    $scenarioId = api_query_param('scenario_id');
    $scenarioId = ($scenarioId !== null && $scenarioId !== '') ? (int) $scenarioId : null;

    return api_result(
        $services['analytics']->buildFindings($analysisCaseId, $scenarioId),
        'Analytics findings loaded successfully.'
    );
});
