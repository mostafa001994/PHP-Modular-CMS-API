<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Application;
use App\Modules\Auth\Middleware\AuthMiddleware;
use App\Modules\Auth\Providers\AuthServiceProvider;
use App\Providers\AppServiceProvider;

$app = new Application([
    'database' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
    ],
]);

$appServiceProvider = new AppServiceProvider();
$appServiceProvider->register($app);

$authServiceProvider = new AuthServiceProvider();
$authServiceProvider->register($app);

$middleware = $app->make(AuthMiddleware::class);

if (!$middleware instanceof AuthMiddleware) {
    throw new RuntimeException(
        'AuthMiddleware dependency injection failed.'
    );
}

echo "AuthMiddleware dependency injection test passed.\n";
