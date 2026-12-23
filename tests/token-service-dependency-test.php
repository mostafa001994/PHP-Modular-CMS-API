<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Application;
use App\Providers\AppServiceProvider;
use App\Modules\Auth\Providers\AuthServiceProvider;
use App\Modules\Auth\Services\TokenService;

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

$tokenService = $app->make(TokenService::class);

if (!$tokenService instanceof TokenService) {
    throw new RuntimeException(
        'TokenService dependency injection failed.'
    );
}

echo "TokenService dependency injection test passed.\n";
