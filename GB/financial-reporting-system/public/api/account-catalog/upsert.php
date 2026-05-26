<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['POST'], function () {
    api_require_auth_user();
    $services = api_services();

    return api_result(
        $services['accountCatalog']->create(api_request_body()),
        'Account created successfully.',
        201
    );
});
