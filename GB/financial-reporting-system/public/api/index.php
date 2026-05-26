<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/backend/api_runtime.php';

api_run(['GET'], function () {
    $config = api_runtime_config();

    return api_result(
        [
            'application' => $config['app']['name'] ?? 'Financial Reporting System',
            'environment' => $config['app']['env'] ?? 'local',
            'api_style' => 'file_endpoints',
            'base_path' => 'api/',
            'examples' => [
                'health' => 'system/health.php',
                'profile' => 'auth/me.php',
                'analysis_cases' => 'analysis-cases/get_all.php',
                'accounts' => 'account-catalog/get_all.php',
                'journal_entries' => 'journal-entries/get_all.php?analysis_case_id=1',
            ],
        ],
        'API index loaded successfully.'
    );
});
