<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['POST'], function () {
    $user = api_require_auth_user();
    $services = api_services();
    $movementId = api_required_int_query('movement_id');

    return api_result(
        $services['movements']->approve($movementId, $user),
        'Movement approved successfully.'
    );
});
