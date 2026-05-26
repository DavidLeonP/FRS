<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Services\JournalEntryService;
use App\Http\Request;
use App\Http\Response;

final class JournalEntryController
{
    private $service;

    public function __construct(JournalEntryService $service)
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

    public function show(Request $request): Response
    {
        $entry = $this->service->find((int) $request->attribute('entryId'));

        if ($entry === null) {
            return Response::json([
                'success' => false,
                'error' => [
                    'code' => 'not_found',
                    'message' => 'Journal entry not found.',
                ],
            ], 404);
        }

        return Response::json([
            'success' => true,
            'data' => $entry,
        ]);
    }

    public function store(Request $request): Response
    {
        try {
            $entry = $this->service->create(
                (int) $request->attribute('id'),
                $request->body(),
                (array) $request->attribute('auth_user', [])
            );

            return Response::json([
                'success' => true,
                'data' => $entry,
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
            $entry = $this->service->approve(
                (int) $request->attribute('entryId'),
                (array) $request->attribute('auth_user', [])
            );

            return Response::json([
                'success' => true,
                'data' => $entry,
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

    public function post(Request $request): Response
    {
        try {
            $entry = $this->service->post(
                (int) $request->attribute('entryId'),
                (array) $request->attribute('auth_user', [])
            );

            return Response::json([
                'success' => true,
                'data' => $entry,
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

    public function cancel(Request $request): Response
    {
        try {
            $entry = $this->service->cancel(
                (int) $request->attribute('entryId'),
                (array) $request->attribute('auth_user', []),
                (string) ($request->body()['reason'] ?? '')
            );

            return Response::json([
                'success' => true,
                'data' => $entry,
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
            $entry = $this->service->reverse(
                (int) $request->attribute('entryId'),
                (array) $request->attribute('auth_user', []),
                (string) ($request->body()['reversal_date'] ?? ''),
                (string) ($request->body()['reason'] ?? '')
            );

            return Response::json([
                'success' => true,
                'data' => $entry,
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

    public function journalBook(Request $request): Response
    {
        return Response::json([
            'success' => true,
            'data' => $this->service->journalBook((int) $request->attribute('id')),
        ]);
    }

    public function trialBalance(Request $request): Response
    {
        return Response::json([
            'success' => true,
            'data' => $this->service->trialBalance((int) $request->attribute('id')),
        ]);
    }
}
