<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['GET'], function () {
    api_require_auth_user();
    $services = api_services();
    $scenarioId = api_required_int_query('scenario_id');

    return api_result(
        $services['assumptions']->getByScenarioId($scenarioId),
        'Scenario assumptions loaded successfully.'
    );
});
