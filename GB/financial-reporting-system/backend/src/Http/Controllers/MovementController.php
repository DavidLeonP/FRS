<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Services\MovementService;
use App\Http\Request;
use App\Http\Response;

final class MovementController
{
    private $service;

    public function __construct(MovementService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request): Response
    {
        $analysisCaseId = (int) $request->attribute('id');

        return Response::json([
            'success' => true,
            'data' => $this->service->listByAnalysisCase($analysisCaseId),
        ]);
    }

    public function store(Request $request): Response
    {
        try {
            $analysisCaseId = (int) $request->attribute('id');
            $movement = $this->service->create(
                $analysisCaseId,
                $request->body(),
                (array) $request->attribute('auth_user', [])
            );

            return Response::json([
                'success' => true,
                'data' => $movement,
            ], 201);
        } catch (\RuntimeException $exception) {
            return Response::json([
                'success' => false,
                'error' => [
                    'code' => 'conflict',
                    'message' => $exception->getMessage(),
                ],
            ], 409);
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

    public function approve(Request $request): Response
    {
        try {
            $movement = $this->service->approve(
                (int) $request->attribute('movementId'),
                (array) $request->attribute('auth_user', [])
            );

            return Response::json([
                'success' => true,
                'data' => $movement,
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

    public function post(Request $request): Response
    {
        try {
            $movement = $this->service->post(
                (int) $request->attribute('movementId'),
                (array) $request->attribute('auth_user', [])
            );

            return Response::json([
                'success' => true,
                'data' => $movement,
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

    public function cancel(Request $request): Response
    {
        try {
            $movement = $this->service->cancel(
                (int) $request->attribute('movementId'),
                (array) $request->attribute('auth_user', []),
                (string) ($request->body()['reason'] ?? '')
            );

            return Response::json([
                'success' => true,
                'data' => $movement,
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

    public function reverse(Request $request): Response
    {
        try {
            $movement = $this->service->reverse(
                (int) $request->attribute('movementId'),
                (array) $request->attribute('auth_user', []),
                (string) ($request->body()['reversal_date'] ?? ''),
                (string) ($request->body()['reason'] ?? '')
            );

            return Response::json([
                'success' => true,
                'data' => $movement,
            ]);
        } catch (\RuntimeException $exception) {
            return Response::json([
                'success' => false,
                'error' => [
                    'code' => 'conflict',
                    'message' => $exception->getMessage(),
                ],
            ], 409);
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
}
