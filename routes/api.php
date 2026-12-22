<?php

declare(strict_types=1);

use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Http\Router;

return function (Router $router): void {

    // API health check
    $router->get('/api/health', function (Request $request): void {
        JsonResponse::send([
            'success' => true,
            'message' => 'API is running.',
        ]);
    });

    // Request information
    $router->get('/api/test', function (Request $request): void {
        JsonResponse::send([
            'success' => true,
            'message' => 'Request received successfully.',
            'request' => [
                'method' => $request->method(),
                'path' => $request->path(),
                'ip' => $request->ip(),
            ],
        ]);
    });

};
