<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['GET'], function () {
    $config = api_runtime_config();

    return api_result(
        [
            'status' => 'ok',
            'application' => $config['app']['name'] ?? 'Financial Reporting System',
            'environment' => $config['app']['env'] ?? 'local',
            'timestamp' => gmdate('c'),
        ],
        'Health check completed successfully.'
    );
});
