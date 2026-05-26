<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Response;

final class HealthController
{
    private $appConfig;

    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
    }

    public function __invoke(Request $request): Response
    {
        return Response::json([
            'success' => true,
            'data' => [
                'status' => 'ok',
                'application' => $this->appConfig['name'] ?? 'Financial Reporting System',
                'environment' => $this->appConfig['env'] ?? 'local',
                'timestamp' => gmdate('c'),
            ],
        ]);
    }
}
