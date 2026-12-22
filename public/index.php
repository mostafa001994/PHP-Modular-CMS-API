<?php

declare(strict_types=1);

use App\Core\Exceptions\ExceptionHandler;
use App\Core\Http\Request;
use App\Core\Http\Router;
use App\Core\Middleware\TestMiddleware;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$config = require dirname(__DIR__) . '/bootstrap/app.php';

// Register exception handler
$exceptionHandler = new ExceptionHandler(
    (bool) $config['debug']
);

$exceptionHandler->register();

// Initialize application
$request = new Request();
$router = new Router();

$router->middleware(new TestMiddleware());


// Register API routes
$registerRoutes = require dirname(__DIR__) . '/routes/api.php';

$registerRoutes($router);

// Dispatch request
$router->dispatch($request);
