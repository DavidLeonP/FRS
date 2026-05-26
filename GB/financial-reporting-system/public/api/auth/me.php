<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['GET'], function () {
    $user = api_require_auth_user();

    return api_result(
        ['user' => $user],
        'Authenticated user loaded successfully.'
    );
});
