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

        $this->routes[$method][] = [
            'path' => $path,
            'handler' => $handler,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $this->normalizePath($request->path());

        // First, check exact routes
        foreach ($this->routes[$method] ?? [] as $route) {
            if ($route['path'] === $path) {
                ($route['handler'])($request, []);

                return;
            }
        }

        // Check dynamic routes
        foreach ($this->routes[$method] ?? [] as $route) {
            $parameters = $this->matchRoute(
                $route['path'],
                $path
            );

            if ($parameters !== null) {
                ($route['handler'])($request, $parameters);

                return;
            }
        }

        // Check whether the path exists with another method
        foreach ($this->routes as $routes) {
            foreach ($routes as $route) {
                if ($this->matchRoute($route['path'], $path) !== null) {
                    JsonResponse::send([
                        'success' => false,
                        'message' => 'Method not allowed.',
                    ], 405);
                }
            }
        }

        // Route not found
        JsonResponse::send([
            'success' => false,
            'message' => 'Route not found.',
        ], 404);
    }

    private function matchRoute(
        string $routePath,
        string $requestPath
    ): ?array {
        preg_match_all(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            $routePath,
            $matches,
            PREG_OFFSET_CAPTURE
        );

        $pattern = '';
        $offset = 0;
        $parameterNames = [];

        foreach ($matches[0] as $index => $match) {
            $placeholder = $match[0];
            $position = $match[1];

            $parameterName = $matches[1][$index][0];

            // Prevent duplicate parameter names
            if (in_array($parameterName, $parameterNames, true)) {
                return null;
            }

            $parameterNames[] = $parameterName;

            // Add the static part of the route
            $staticPart = substr(
                $routePath,
                $offset,
                $position - $offset
            );

            $pattern .= preg_quote($staticPart, '~');

            // Add a named parameter
            $pattern .= '(?P<' . $parameterName . '>[^/]+)';

            $offset = $position + strlen($placeholder);
        }

        // Add the remaining static part
        $remainingPart = substr($routePath, $offset);

        $pattern .= preg_quote($remainingPart, '~');

        $pattern = '~^' . $pattern . '$~';

        if (!preg_match($pattern, $requestPath, $matchedValues)) {
            return null;
        }

        $parameters = [];

        foreach ($parameterNames as $name) {
            $parameters[$name] = rawurldecode(
                $matchedValues[$name]
            );
        }

        return $parameters;
    }

    private function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');

        return $path === '' ? '/' : $path;
    }
}
