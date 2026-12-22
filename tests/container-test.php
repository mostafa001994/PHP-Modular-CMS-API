<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Container\Container;
use App\Modules\User\Services\UserService;

$container = new Container();

$container->bind(UserService::class);

$service = $container->make(UserService::class);

echo $service->getMessage() . PHP_EOL;

var_dump($service instanceof UserService);
var_dump($container->has(UserService::class));


$container->singleton(UserService::class);

$first = $container->make(UserService::class);
$second = $container->make(UserService::class);

var_dump($first === $second);