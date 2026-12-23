<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Http\Router;
use App\Modules\Access\Controllers\AccessController;
use App\Modules\Auth\Middleware\AuthMiddleware;

return static function (
    Router $router,
    Application $app
): void {
    $authMiddleware = $app->make(AuthMiddleware::class);

    $controller = $app->make(AccessController::class);

    $router->group([
        'prefix' => '/api/v1/access',
    ], static function (Router $router) use (
        $authMiddleware,
        $controller
    ): void {
        $router->get(
            '/me',
            [$controller, 'me'],
            [$authMiddleware]
        );
    });
};
