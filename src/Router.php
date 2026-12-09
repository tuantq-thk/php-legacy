<?php

declare(strict_types=1);

namespace App;

use App\Middleware\Middleware;

final class Router
{
    /** @var array<string, array{handler: callable, middleware: list<Middleware>}> */
    private array $routes = [];

    public function __construct(private $notFound = null, private $methodNotAllowed = null)
    {
    }

    /** @param list<Middleware> $middleware */
    public function get(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    /** @param list<Middleware> $middleware */
    public function post(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function dispatch(string $method, string $path): void
    {
        $route = $this->routes[$method . ' ' . $path] ?? null;

        if ($route === null) {
            $allowed = [];
            foreach ($this->routes as $key => $_route) {
                [$routeMethod, $routePath] = explode(' ', $key, 2);
                if ($routePath === $path) {
                    $allowed[] = $routeMethod;
                }
            }

            if ($allowed !== []) {
                http_response_code(405);
                header('Allow: ' . implode(', ', $allowed));
                echo $this->methodNotAllowed !== null ? (string) ($this->methodNotAllowed)() : '405 Method Not Allowed';
                return;
            }

            http_response_code(404);
            echo $this->notFound !== null ? (string) ($this->notFound)() : '404 Not Found';
            return;
        }

        $handler = $route['handler'];
        foreach (array_reverse($route['middleware']) as $middleware) {
            $next = $handler;
            $handler = static fn (): string => (string) $middleware->handle($next);
        }

        echo (string) $handler();
    }

    /** @param list<Middleware> $middleware */
    private function add(string $method, string $path, callable $handler, array $middleware): void
    {
        $this->routes[$method . ' ' . $path] = [
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }
}
