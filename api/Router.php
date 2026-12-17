<?php
namespace NerfOps\Api;

use NerfOps\Api\Support\JsonResponse;

final class Router
{
    private $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function put(string $path, callable $handler): void
    {
        $this->add('PUT', $path, $handler);
    }

    public function patch(string $path, callable $handler): void
    {
        $this->add('PATCH', $path, $handler);
    }

    public function delete(string $path, callable $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    public function dispatch(string $method, string $path): void
    {
        $pathMatched = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }
            call_user_func_array($route['handler'], array_slice($matches, 1));
            return;
        }
        if ($pathMatched) {
            JsonResponse::error(405, 'Method not allowed.');
        }
        JsonResponse::error(404, 'API endpoint not found.');
    }

    private function add(string $method, string $path, callable $handler): void
    {
        $quoted = preg_quote(trim($path, '/'), '#');
        $pattern = preg_replace('/\\\\\{([a-zA-Z_][a-zA-Z0-9_]*)\\\\\}/', '([1-9][0-9]*)', $quoted);
        $this->routes[] = [
            'method' => $method,
            'pattern' => '#^' . $pattern . '$#',
            'handler' => $handler,
        ];
    }
}
