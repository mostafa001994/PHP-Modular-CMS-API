<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Application;
use App\Core\Exceptions\ExceptionHandler;
use App\Core\Http\Request;
use App\Core\Http\Router;

$app = require dirname(__DIR__) . '/bootstrap/app.php';

$container = $app->container();

// Check registered services.
var_dump($container->has(ExceptionHandler::class));
var_dump($container->has(Request::class));
var_dump($container->has(Router::class));

// Check singleton behavior.
$first = $app->make(ExceptionHandler::class);
$second = $app->make(ExceptionHandler::class);

var_dump($first === $second);

// Check application instance.
var_dump($app instanceof Application);
