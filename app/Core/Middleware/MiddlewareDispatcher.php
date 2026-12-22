<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Http\Request;
use Closure;
use InvalidArgumentException;

class MiddlewareDispatcher
{
    /**
     * Execute middleware pipeline.
     *
     * @param array $middlewares
     * @param callable $destination
     */
    public function dispatch(
        Request $request,
        array $middlewares,
        callable $destination
    ): mixed {
        $pipeline = array_reduce(
            array_reverse($middlewares),
            function (callable $next, mixed $middleware): Closure {
                if (!$middleware instanceof MiddlewareInterface) {
                    throw new InvalidArgumentException(
                        'Middleware must implement MiddlewareInterface.'
                    );
                }

                return function (Request $request) use (
                    $middleware,
                    $next
                ): mixed {
                    return $middleware->handle($request, $next);
                };
            },
            $destination
        );

        return $pipeline($request);
    }
}
