<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Http\Request;

class TestMiddleware implements MiddlewareInterface
{
    public function handle(
        Request $request,
        callable $next
    ): mixed {
        return $next($request);
    }
}
