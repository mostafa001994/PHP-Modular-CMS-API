<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Container\Container;
use App\Core\Exceptions\ExceptionHandler;
use App\Core\Http\Request;
use App\Core\Http\Router;
use App\Core\Middleware\TestMiddleware;

$config = require dirname(__DIR__) . '/config/app.php';

// Set application timezone.
date_default_timezone_set($config['timezone']);

// Configure error reporting.
error_reporting(E_ALL);

ini_set(
    'display_errors',
    $config['debug'] ? '1' : '0'
);

ini_set('log_errors', '1');

// Create application.
$app = new Application($config);

$container = $app->container();

// Register core services.
$container->singleton(
    ExceptionHandler::class,
    fn (Container $container): ExceptionHandler =>
        new ExceptionHandler((bool) $app->config('debug', false))
);

$container->bind(Request::class);

$container->bind(Router::class);

$container->bind(TestMiddleware::class);

// Return application instance.
return $app;
