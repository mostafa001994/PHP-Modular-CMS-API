<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Exceptions\HttpException;
use App\Core\Middleware\MiddlewareDispatcher;
use App\Core\Middleware\MiddlewareInterface;
use InvalidArgumentException;

class Router
{
    private array $routes = [];

    private array $middlewares = [];

    private array $groupStack = [];

    private MiddlewareDispatcher $middlewareDispatcher;

    public function __construct()
    {
        $this->middlewareDispatcher = new MiddlewareDispatcher();
    }

    public function get(
        string $path,
        callable $handler,
        array $middlewares = []
    ): void {
        $this->add('GET', $path, $handler, $middlewares);
    }

    public function post(
        string $path,
        callable $handler,
        array $middlewares = []
    ): void {
        $this->add('POST', $path, $handler, $middlewares);
    }

    public function put(
        string $path,
        callable $handler,
        array $middlewares = []
    ): void {
        $this->add('PUT', $path, $handler, $middlewares);
    }

    public function patch(
        string $path,
        callable $handler,
        array $middlewares = []
    ): void {
        $this->add('PATCH', $path, $handler, $middlewares);
    }

    public function delete(
        string $path,
        callable $handler,
        array $middlewares = []
    ): void {
        $this->add('DELETE', $path, $handler, $middlewares);
    }

    public function middleware(
        MiddlewareInterface $middleware
    ): void {
        $this->middlewares[] = $middleware;
    }

    public function group(
        array $attributes,
        callable $callback
    ): void {
        $parent = end($this->groupStack);

        $parentPrefix = $parent['prefix'] ?? '';

        $prefix = $this->normalizePrefix(
            $parentPrefix . '/' . trim(
                (string) ($attributes['prefix'] ?? ''),
                '/'
            )
        );

        $parentMiddlewares = $parent['middleware'] ?? [];

        $groupMiddlewares = $attributes['middleware'] ?? [];

        if (!is_array($groupMiddlewares)) {
            throw new InvalidArgumentException(
                'Group middleware must be an array.'
            );
        }

        foreach ($groupMiddlewares as $middleware) {
            if (!$middleware instanceof MiddlewareInterface) {
                throw new InvalidArgumentException(
                    'Group middleware must implement MiddlewareInterface.'
                );
            }
        }

        $this->groupStack[] = [
            'prefix' => $prefix,
            'middleware' => array_merge(
                $parentMiddlewares,
                $groupMiddlewares
            ),
        ];

        try {
            $callback($this);
        } finally {
            array_pop($this->groupStack);
        }
    }

    private function add(
        string $method,
        string $path,
        callable $handler,
        array $middlewares = []
    ): void {
        $group = end($this->groupStack);

        $prefix = $group['prefix'] ?? '';

        $path = $this->normalizePath(
            $prefix . '/' . trim($path, '/')
        );

        foreach ($middlewares as $middleware) {
            if (!$middleware instanceof MiddlewareInterface) {
                throw new InvalidArgumentException(
                    'Route middleware must implement MiddlewareInterface.'
                );
            }
        }

        $groupMiddlewares = $group['middleware'] ?? [];

        $this->routes[$method][] = [
            'path' => $path,
            'handler' => $handler,
            'middlewares' => array_merge(
                $groupMiddlewares,
                $middlewares
            ),
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();

        $path = $this->normalizePath($request->path());

        foreach ($this->routes[$method] ?? [] as $route) {
            $parameters = $this->matchRoute(
                $route['path'],
                $path
            );

            if ($parameters !== null) {
                $this->runRoute(
                    $request,
                    $route,
                    $parameters
                );

                return;
            }
        }

        foreach ($this->routes as $routes) {
            foreach ($routes as $route) {
                if ($this->matchRoute($route['path'], $path) !== null) {
                    throw new HttpException(
                        'Method not allowed.',
                        405
                    );
                }
            }
        }

        throw new HttpException(
            'Route not found.',
            404
        );
    }

    private function runRoute(
        Request $request,
        array $route,
        array $parameters
    ): void {
        $middlewares = array_merge(
            $this->middlewares,
            $route['middlewares']
        );

        $this->middlewareDispatcher->dispatch(
            $request,
            $middlewares,
            function (Request $request) use (
                $route,
                $parameters
            ): mixed {
                return ($route['handler'])(
                    $request,
                    $parameters
                );
            }
        );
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

            if (in_array($parameterName, $parameterNames, true)) {
                return null;
            }

            $parameterNames[] = $parameterName;

            $staticPart = substr(
                $routePath,
                $offset,
                $position - $offset
            );

            $pattern .= preg_quote($staticPart, '~');

            $pattern .= '(?P<' . $parameterName . '>[^/]+)';

            $offset = $position + strlen($placeholder);
        }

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

    private function normalizePrefix(string $prefix): string
    {
        if ($prefix === '' || $prefix === '/') {
            return '';
        }

        return '/' . trim($prefix, '/');
    }
}
