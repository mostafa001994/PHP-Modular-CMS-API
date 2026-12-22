<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Application;
use App\Core\Database\DatabaseManager;
use App\Modules\User\Providers\UserServiceProvider;
use App\Modules\User\Services\UserService;

$config = [
    'database' => [
        'default' => 'sqlite',
        'connections' => [
            'sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
            ],
        ],
    ],
];

$app = new Application($config);

// Register database manager.
$database = new DatabaseManager($config['database']);

$app->container()->instance(
    DatabaseManager::class,
    $database
);

// Register user service provider.
$provider = new UserServiceProvider();

$provider->register($app);

// Resolve user service.
$service = $app->container()->make(UserService::class);

assert($service instanceof UserService);

echo "UserService provider test passed successfully." . PHP_EOL;
