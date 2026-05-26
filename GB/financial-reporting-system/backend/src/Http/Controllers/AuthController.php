<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Response;

final class AuthController
{
    public function me(Request $request): Response
    {
        return Response::json([
            'success' => true,
            'data' => [
                'user' => $request->attribute('auth_user'),
            ],
        ]);
    }
}
