<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Services\AnalysisCaseService;
use App\Http\Request;
use App\Http\Response;

final class AnalysisCaseController
{
    private $service;

    public function __construct(AnalysisCaseService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request): Response
    {
        return Response::json([
            'success' => true,
            'data' => $this->service->all(),
        ]);
    }
}
