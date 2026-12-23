<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Http\Router;
use App\Modules\Auth\Controllers\OtpController;

return function (
    Router $router,
    Application $app
): void {
    $otpController = $app->make(OtpController::class);

    $router->group([
        'prefix' => '/api/v1/auth',
    ], function (Router $router) use ($otpController): void {
        $router->post(
            '/otp/request',
            [$otpController, 'requestCode']
        );

        $router->post(
            '/otp/verify',
            [$otpController, 'verify']
        );
    });
};