<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['POST'], function () {
    api_require_auth_user();
    $services = api_services();
    $statementId = api_required_int_query('statement_id');

    return api_result(
        $services['statements']->mapLines($statementId, api_request_body()),
        'Statement mapping saved successfully.'
    );
});
