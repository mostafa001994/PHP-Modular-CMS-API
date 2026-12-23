<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Http\Router;
use App\Modules\Access\Middleware\PermissionMiddleware;
use App\Modules\Access\Services\UserAccessService;
use App\Modules\Auth\Middleware\AuthMiddleware;
use App\Modules\User\Controllers\UserController;

return function (
    Router $router,
    Application $app
): void {
    $userController = $app->make(UserController::class);
    $authMiddleware = $app->make(AuthMiddleware::class);
    $accessService = $app->make(UserAccessService::class);

    $router->group([
        'prefix' => '/api/v1/admin',
        'middleware' => [
            $authMiddleware,
        ],
    ], function (Router $router) use (
        $userController,
        $accessService
    ): void {
        $router->get(
            '/users',
            [$userController, 'index'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'users.view'
                ),
            ]
        );

        $router->get(
            '/users/{id}',
            [$userController, 'show'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'users.view'
                ),
            ]
        );

        $router->post(
            '/users',
            [$userController, 'store'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'users.create'
                ),
            ]
        );

        $router->put(
            '/users/{id}',
            [$userController, 'update'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'users.update'
                ),
            ]
        );

        $router->patch(
            '/users/{id}',
            [$userController, 'update'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'users.update'
                ),
            ]
        );

        $router->delete(
            '/users/{id}',
            [$userController, 'destroy'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'users.delete'
                ),
            ]
        );
    });
};
