<?php

declare(strict_types=1);

use App\Core\Http\Request;
use App\Core\Http\Router;
use App\Modules\User\Controllers\UserController;

return function (Router $router): void {

    $userController = new UserController();

    $router->group([
        'prefix' => '/api/v1',
    ], function (Router $router) use ($userController): void {

        $router->get('/health', function (Request $request): void {
            \App\Core\Http\JsonResponse::send([
                'success' => true,
                'message' => 'API is running.',
            ]);
        });

        $router->get(
            '/users',
            [$userController, 'index']
        );

        $router->get(
            '/users/{id}',
            [$userController, 'show']
        );

        $router->post(
            '/users', [$userController, 'store']
        );
        
    });
};
