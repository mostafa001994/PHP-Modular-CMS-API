<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Http\Router;
use App\Modules\User\Controllers\UserController;

return function (
    Router $router,
    Application $app
): void {
    $userController = $app->make(UserController::class);

    $router->group([
        'prefix' => '/api/v1',
    ], function (Router $router) use ($userController): void {
        $router->get(
            '/users',
            [$userController, 'index']
        );

        $router->get(
            '/users/{id}',
            [$userController, 'show']
        );

        $router->post(
            '/users',
            [$userController, 'store']
        );

        $router->put(
            '/users/{id}',
            [$userController, 'update']
        );

        $router->patch(
            '/users/{id}',
            [$userController, 'update']
        );

        $router->delete(
            '/users/{id}',
            [$userController, 'destroy']
        );
    });
};
