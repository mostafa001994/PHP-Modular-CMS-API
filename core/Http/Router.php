<?php

declare(strict_types=1);

namespace App\Core\Http;

class Router
{
    private array $routes = [];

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

    private function add(
        string $method,
        string $path,
        callable $handler
    ): void {
        $path = $this->normalizePath($path);

        $this->routes[$method][$path] = $handler;
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $this->normalizePath($request->path());

        if (isset($this->routes[$method][$path])) {
            $handler = $this->routes[$method][$path];

            $handler($request);

            return;
        }

        // Check whether the path exists with another HTTP method
        foreach ($this->routes as $registeredMethod => $routes) {
            if (isset($routes[$path])) {
                JsonResponse::send([
                    'success' => false,
                    'message' => 'Method not allowed.',
                ], 405);
            }
        }

        // Route not found
        JsonResponse::send([
            'success' => false,
            'message' => 'Route not found.',
        ], 404);
    }

    private function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');

        return $path === '' ? '/' : $path;
    }
}
