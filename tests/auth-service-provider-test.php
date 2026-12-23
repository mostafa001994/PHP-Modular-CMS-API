<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Application;
use App\Core\Database\DatabaseManager;
use App\Modules\Auth\Providers\AuthServiceProvider;
use App\Modules\Auth\Repositories\OtpVerificationRepository;

$config = [
    'default' => 'sqlite',
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ],
    ],
];

$app = new Application($config);

$app->container()->instance(
    DatabaseManager::class,
    new DatabaseManager($config)
);

$provider = new AuthServiceProvider();

$provider->register($app);

$repository = $app->make(
    OtpVerificationRepository::class
);

assert(
    $repository instanceof OtpVerificationRepository
);

echo "Auth service provider test passed successfully.\n";
