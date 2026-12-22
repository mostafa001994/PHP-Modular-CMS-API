<?php

declare(strict_types=1);

use App\Core\Exceptions\ExceptionHandler;
use App\Core\Http\Request;
use App\Core\Http\Router;
use App\Core\Middleware\TestMiddleware;

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Bootstrap application.
$app = require dirname(__DIR__) . '/bootstrap/app.php';

// Resolve and register exception handler.
$exceptionHandler = $app->make(ExceptionHandler::class);

$exceptionHandler->register();

// Resolve core services.
$request = $app->make(Request::class);

$router = $app->make(Router::class);

// Register global middleware.
$router->middleware(
    $app->make(TestMiddleware::class)
);

// Register API routes.
$registerRoutes = require dirname(__DIR__) . '/routes/api.php';

$registerRoutes($router);

// Dispatch request.
$router->dispatch($request);
