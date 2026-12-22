<?php

declare(strict_types=1);

use App\Core\Http\Request;
use App\Core\Http\Router;

// Bootstrap application
$config = require dirname(__DIR__) . '/bootstrap/app.php';

$rootPath = dirname(__DIR__);

// Load HTTP classes
require_once $rootPath . '/core/Http/JsonResponse.php';
require_once $rootPath . '/core/Http/Request.php';
require_once $rootPath . '/core/Http/Router.php';

// Create request and router
$request = new Request();
$router = new Router();

// Register API routes
$registerRoutes = require $rootPath . '/routes/api.php';

$registerRoutes($router);

// Dispatch request
$router->dispatch($request);
