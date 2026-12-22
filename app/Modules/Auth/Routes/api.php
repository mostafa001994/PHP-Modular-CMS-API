<?php

declare(strict_types=1);

use App\Core\Http\Router;

return function (
    Router $router
): void {
    $router->group([
        'prefix' => '/api/v1/auth',
    ], function (Router $router): void {
        // Auth routes will be registered here.
    });
};
