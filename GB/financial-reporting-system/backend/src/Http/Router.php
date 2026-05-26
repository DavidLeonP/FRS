<?php

declare(strict_types=1);

namespace App\Http;

use Closure;

final class Router
{
    /** @var array<int, array<string, mixed>> */
    private $routes = [];

    /**
     * @param callable(Request): Response $handler
     * @param array<int, callable(Request, callable): Response> $middleware
     */
    public function add(string $method, string $pattern, callable $handler, array $middleware = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): Response
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method()) {
                continue;
            }

            $matches = [];
            $regex = $this->patternToRegex($route['pattern']);

            if (!preg_match($regex, $request->path(), $matches)) {
                continue;
            }

            foreach ($matches as $key => $value) {
                if (!is_int($key)) {
                    $request = $request->withAttribute($key, $value);
                }
            }

            $handler = $route['handler'];
            $pipeline = array_reduce(
                array_reverse($route['middleware']),
                /**
                 * @param Closure(Request): Response $next
                 * @param callable(Request, callable): Response $layer
                 */
                static function (Closure $next, callable $layer): Closure {
                    return static function (Request $request) use ($layer, $next): Response {
                        return $layer($request, $next);
                    };
                },
                static function (Request $request) use ($handler): Response {
                    return $handler($request);
                }
            );

            return $pipeline($request);
        }

        return Response::json([
            'success' => false,
            'error' => [
                'code' => 'not_found',
                'message' => 'Route not found.',
            ],
        ], 404);
    }

    private function patternToRegex(string $pattern): string
    {
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);

        return '#^' . $regex . '$#';
    }
}
