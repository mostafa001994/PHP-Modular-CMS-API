<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Http\Router;
use App\Modules\Auth\Controllers\AuthController;
use App\Modules\Auth\Controllers\OtpController;
use App\Modules\Auth\Middleware\AuthMiddleware;

return function (
    Router $router,
    Application $app
): void {
    $otpController = $app->make(OtpController::class);
    $authController = $app->make(AuthController::class);
    $authMiddleware = $app->make(AuthMiddleware::class);

    $router->group([
        'prefix' => '/api/v1/auth',
    ], function (Router $router) use (
        $otpController,
        $authController,
        $authMiddleware
    ): void {
        // Public OTP routes.
        $router->post(
            '/otp/request',
            [$otpController, 'requestCode']
        );

        $router->post(
            '/otp/verify',
            [$otpController, 'verify']
        );

        // Protected authentication routes.
        $router->group([
            'middleware' => [$authMiddleware],
        ], function (Router $router) use ($authController): void {
            $router->get(
                '/me',
                [$authController, 'me']
            );
        });
    });
};
