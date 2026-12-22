<?php

declare(strict_types=1);

use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Http\Router;
use App\Core\Middleware\TestMiddleware;

return function (Router $router): void {

    // Public routes
    $router->group([
        'prefix' => '/api/v1',
    ], function (Router $router): void {

        $router->get('/health', function (Request $request): void {
            JsonResponse::send([
                'success' => true,
                'message' => 'API is running.',
            ]);
        });

        $router->get('/users/{id}', function (
            Request $request,
            array $parameters
        ): void {
            JsonResponse::send([
                'success' => true,
                'user_id' => $parameters['id'],
            ]);
        });

        $router->get('/products/{slug}', function (
            Request $request,
            array $parameters
        ): void {
            JsonResponse::send([
                'success' => true,
                'product_slug' => $parameters['slug'],
            ]);
        });
    });

    // Middleware protected group
    $router->group([
        'prefix' => '/api/v1/protected',
        'middleware' => [
            new TestMiddleware(),
        ],
    ], function (Router $router): void {

        $router->get('/dashboard', function (Request $request): void {
            JsonResponse::send([
                'success' => true,
                'message' => 'Protected dashboard.',
            ]);
        });
    });

    // Nested groups
    $router->group([
        'prefix' => '/api/v1/admin',
        'middleware' => [
            new TestMiddleware(),
        ],
    ], function (Router $router): void {

        $router->group([
            'prefix' => '/products',
        ], function (Router $router): void {

            $router->get('/', function (Request $request): void {
                JsonResponse::send([
                    'success' => true,
                    'message' => 'Admin products.',
                ]);
            });
        });
    });
};
