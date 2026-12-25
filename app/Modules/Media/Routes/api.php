<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Http\Router;
use App\Modules\Access\Middleware\PermissionMiddleware;
use App\Modules\Access\Services\UserAccessService;
use App\Modules\Auth\Middleware\AuthMiddleware;
use App\Modules\Media\Controllers\MediaController;

return static function (
    Router $router,
    Application $app
): void {
    $mediaController = $app->make(MediaController::class);

    $authMiddleware = $app->make(AuthMiddleware::class);

    $accessService = $app->make(UserAccessService::class);

    $router->group([
        'prefix' => '/api/v1/admin',
        'middleware' => [
            $authMiddleware,
        ],
    ], static function (Router $router) use (
        $mediaController,
        $accessService
    ): void {
        $viewPermission = new PermissionMiddleware(
            $accessService,
            'media.view'
        );

        $router->get(
            '/media',
            [$mediaController, 'index'],
            [$viewPermission]
        );

        $router->get(
            '/media/{id}/file',
            [$mediaController, 'file'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'media.view'
                ),
            ]
        );

        $router->get(
            '/media/{id}/download',
            [$mediaController, 'download'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'media.view'
                ),
            ]
        );

        $router->get(
            '/media/{id}',
            [$mediaController, 'show'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'media.view'
                ),
            ]
        );

        $router->post(
            '/media',
            [$mediaController, 'store'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'media.upload'
                ),
            ]
        );

        $router->put(
            '/media/{id}',
            [$mediaController, 'update'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'media.update'
                ),
            ]
        );

        $router->patch(
            '/media/{id}',
            [$mediaController, 'update'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'media.update'
                ),
            ]
        );

        $router->delete(
            '/media/{id}',
            [$mediaController, 'destroy'],
            [
                new PermissionMiddleware(
                    $accessService,
                    'media.delete'
                ),
            ]
        );
    });
};