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

    // Get user by ID
    $router->get('/api/users/{id}', function (Request $request, array $params): void {
        JsonResponse::send([
            'success' => true,
            'message' => 'User retrieved successfully.',
            'data' => [
                'id' => $params['id'],
            ],
        ]);
    });

    // Get product by slug
    $router->get('/api/products/{slug}', function (Request $request, array $params): void {
        JsonResponse::send([
            'success' => true,
            'message' => 'Product retrieved successfully.',
            'data' => [
                'slug' => $params['slug'],
            ],
        ]);
    });

    // Get product by category and product ID
    $router->get(
        '/api/categories/{categoryId}/products/{productId}',
        function (Request $request, array $params): void {
            JsonResponse::send([
                'success' => true,
                'message' => 'Product retrieved successfully.',
                'data' => [
                    'category_id' => $params['categoryId'],
                    'product_id' => $params['productId'],
                ],
            ]);
        }
    );

    $router->get('/api/test-error', function (Request $request): void {
        throw new \RuntimeException('This is a test exception.');
    });

    $router->get('/api/test-http-error', function (Request $request): void {
        throw new \App\Core\Exceptions\HttpException(
            'User not found.',
            404
        );
    });




};
