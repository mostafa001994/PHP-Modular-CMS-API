<?php

declare(strict_types=1);

use App\Core\Exceptions\ExceptionHandler;
use App\Core\Http\Request;
use App\Core\Http\Router;
use App\Core\Middleware\TestMiddleware;
use App\Core\Modules\ModuleManager;

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Bootstrap application.
$app = require dirname(__DIR__) . '/bootstrap/app.php';

// Register exception handler.
$exceptionHandler = $app->make(ExceptionHandler::class);

$exceptionHandler->register();

// Resolve core services.
$request = $app->make(Request::class);

$router = $app->make(Router::class);

// Register global middleware.
$router->middleware(
    $app->make(TestMiddleware::class)
);

// Register central API routes.
$registerRoutes = require dirname(__DIR__) . '/routes/api.php';

$registerRoutes($router);

// Register module routes.
$moduleManager = $app->make(ModuleManager::class);

$moduleManager->registerRoutes($router);

// Dispatch request.
$router->dispatch($request);