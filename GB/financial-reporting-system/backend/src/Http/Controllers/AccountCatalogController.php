<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Services\AccountCatalogService;
use App\Http\Request;
use App\Http\Response;

final class AccountCatalogController
{
    private $service;

    public function __construct(AccountCatalogService $service)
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

    public function store(Request $request): Response
    {
        try {
            $account = $this->service->create($request->body());

            return Response::json([
                'success' => true,
                'data' => $account,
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
}
