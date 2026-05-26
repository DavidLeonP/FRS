<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Services\PeriodService;
use App\Http\Request;
use App\Http\Response;

final class PeriodController
{
    private $service;

    public function __construct(PeriodService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request): Response
    {
        return Response::json([
            'success' => true,
            'data' => $this->service->listByAnalysisCase((int) $request->attribute('id')),
        ]);
    }

    public function ensure(Request $request): Response
    {
        try {
            $period = $this->service->ensurePeriodForDate(
                (int) $request->attribute('id'),
                (string) ($request->body()['date'] ?? '')
            );

            return Response::json([
                'success' => true,
                'data' => $period,
            ], 201);
        } catch (\InvalidArgumentException $exception) {
            return Response::json([
                'success' => false,
                'error' => [
                    'code' => 'validation_error',
                    'message' => $exception->getMessage(),
                ],
            ], 422);
        }
    }

    public function close(Request $request): Response
    {
        try {
            $period = $this->service->close(
                (int) $request->attribute('periodId'),
                (array) $request->attribute('auth_user', [])
            );

            return Response::json([
                'success' => true,
                'data' => $period,
            ]);
        } catch (\RuntimeException $exception) {
            return Response::json([
                'success' => false,
                'error' => [
                    'code' => 'conflict',
                    'message' => $exception->getMessage(),
                ],
            ], 409);
        }
    }

    public function reopen(Request $request): Response
    {
        try {
            $period = $this->service->reopen(
                (int) $request->attribute('periodId'),
                (array) $request->attribute('auth_user', [])
            );

            return Response::json([
                'success' => true,
                'data' => $period,
            ]);
        } catch (\RuntimeException $exception) {
            return Response::json([
                'success' => false,
                'error' => [
                    'code' => 'conflict',
                    'message' => $exception->getMessage(),
                ],
            ], 409);
        }
    }
}
