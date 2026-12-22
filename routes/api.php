<?php

declare(strict_types=1);

use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Http\Router;

use App\Core\Middleware\TestMiddleware;

return function (Router $router): void {

    // Public route
    $router->get('/api/health', function (Request $request): void {
        JsonResponse::send([
            'success' => true,
            'message' => 'API is running.',
        ]);
    });

    // Route with specific middleware
    $router->get(
        '/api/protected',
        function (Request $request): void {
            JsonResponse::send([
                'success' => true,
                'message' => 'Protected route accessed.',
            ]);
        },
        [
            new TestMiddleware(),
        ]
    );
};
