<?php

declare(strict_types=1);

$bootstrapUser = (string) app_env('BASIC_AUTH_BOOTSTRAP_USER', 'admin');
$bootstrapPassword = (string) app_env('BASIC_AUTH_BOOTSTRAP_PASSWORD', 'admin123');

return [
    'realm' => (string) app_env('BASIC_AUTH_REALM', 'Financial Reporting System API'),
    'bootstrap_users' => [
        [
            'username' => $bootstrapUser,
            'password_hash' => password_hash($bootstrapPassword, PASSWORD_DEFAULT),
            'full_name' => 'Bootstrap Administrator',
            'roles' => ['administrator', 'analyst'],
        ],
    ],
];
