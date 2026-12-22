<?php

declare(strict_types=1);

use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Http\Router;

return function (Router $router): void {

    $router->group([
        'prefix' => '/api/v1',
    ], function (Router $router): void {

        // Health Check
        $router->get('/health', function (Request $request): void {
            JsonResponse::send([
                'success' => true,
                'message' => 'API is running.',
            ]);
        });

        // Request Test
        $router->post('/test-request', function (Request $request): never {
            JsonResponse::success(
                data: [
                    'method' => $request->method(),
                    'path' => $request->path(),
                    'all' => $request->all(),
                    'name' => $request->input('name'),
                    'email_exists' => $request->has('email'),
                    'is_json' => $request->isJson(),
                    'page' => $request->query('page', 1),
                    'ip' => $request->ip(),
                ],
                message: 'Request tested successfully.'
            );
        });
    });
};