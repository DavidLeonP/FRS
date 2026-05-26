<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Auth\StaticUserProvider;

final class BasicAuthMiddleware
{
    private $users;
    private $realm;

    public function __construct(StaticUserProvider $users, string $realm)
    {
        $this->users = $users;
        $this->realm = $realm;
    }

    public function __invoke(Request $request, callable $next): Response
    {
        $header = $request->header('authorization');

        if (!$header || strncmp($header, 'Basic ', 6) !== 0) {
            return $this->unauthorized();
        }

        $decoded = base64_decode(substr($header, 6), true);

        if (!$decoded || strpos($decoded, ':') === false) {
            return $this->unauthorized();
        }

        [$username, $password] = explode(':', $decoded, 2);
        $user = $this->users->validate($username, $password);

        if ($user === null) {
            return $this->unauthorized();
        }

        return $next($request->withAttribute('auth_user', $user));
    }

    private function unauthorized(): Response
    {
        return Response::json([
            'success' => false,
            'error' => [
                'code' => 'unauthorized',
                'message' => 'Valid Basic Authentication credentials are required.',
            ],
        ], 401, [
            'WWW-Authenticate' => sprintf('Basic realm="%s"', $this->realm),
            'Cache-Control' => 'no-store',
        ]);
    }
}
