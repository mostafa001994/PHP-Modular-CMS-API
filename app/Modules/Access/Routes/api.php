<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Http\Router;
use App\Modules\Access\Controllers\AccessController;
use App\Modules\Access\Controllers\PermissionController;
use App\Modules\Access\Controllers\RoleController;
use App\Modules\Access\Middleware\PermissionMiddleware;
use App\Modules\Access\Services\UserAccessService;
use App\Modules\Auth\Middleware\AuthMiddleware;

return static function (
    Router $router,
    Application $app
): void {
    $authMiddleware = $app->make(AuthMiddleware::class);

    $accessController = $app->make(AccessController::class);

    $router->group([
        'prefix' => '/api/v1/access',
    ], static function (Router $router) use (
        $authMiddleware,
        $accessController
    ): void {
        $router->get(
            '/me',
            [$accessController, 'me'],
            [$authMiddleware]
        );
    });

    $roleController = $app->make(RoleController::class);
    $permissionController = $app->make(PermissionController::class);
    $accessService = $app->make(UserAccessService::class);

    $router->group([
        'prefix' => '/api/v1/admin',
        'middleware' => [
            $authMiddleware,
        ],
    ], static function (Router $router) use (
        $roleController,
        $permissionController,
        $accessService
    ): void {
        // Role management routes.
        $router->get(
            '/roles',
            [$roleController, 'index'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'roles.view'
                ),
            ]
        );

        $router->get(
            '/roles/{id}',
            [$roleController, 'show'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'roles.view'
                ),
            ]
        );

        $router->post(
            '/roles',
            [$roleController, 'store'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'roles.create'
                ),
            ]
        );

        $router->put(
            '/roles/{id}',
            [$roleController, 'update'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'roles.update'
                ),
            ]
        );

        $router->patch(
            '/roles/{id}',
            [$roleController, 'update'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'roles.update'
                ),
            ]
        );

        $router->delete(
            '/roles/{id}',
            [$roleController, 'destroy'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'roles.delete'
                ),
            ]
        );

        // Permission management routes.
        $router->get(
            '/permissions',
            [$permissionController, 'index'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'permissions.view'
                ),
            ]
        );

        $router->get(
            '/permissions/{id}',
            [$permissionController, 'show'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'permissions.view'
                ),
            ]
        );

        $router->post(
            '/permissions',
            [$permissionController, 'store'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'permissions.create'
                ),
            ]
        );

        $router->put(
            '/permissions/{id}',
            [$permissionController, 'update'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'permissions.update'
                ),
            ]
        );

        $router->patch(
            '/permissions/{id}',
            [$permissionController, 'update'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'permissions.update'
                ),
            ]
        );

        $router->delete(
            '/permissions/{id}',
            [$permissionController, 'destroy'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'permissions.delete'
                ),
            ]
        );
    });
};
