<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['GET'], function () {
    api_require_auth_user();
    $services = api_services();
    $limit = (int) (api_query_param('limit', 20));

    if ($limit <= 0) {
        $limit = 20;
    }

    return api_result(
        $services['reports']->listRecent($limit),
        'Recent reports loaded successfully.'
    );
});
