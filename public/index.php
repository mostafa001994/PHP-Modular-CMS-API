<?php

declare(strict_types=1);

use App\Core\Http\Request;
use App\Core\Http\Router;

// Load Composer autoloader
require_once dirname(__DIR__) . '/vendor/autoload.php';

// Bootstrap application
$config = require dirname(__DIR__) . '/bootstrap/app.php';

// Create request and router
$request = new Request();
$router = new Router();

// Register API routes
$registerRoutes = require dirname(__DIR__) . '/routes/api.php';

$registerRoutes($router);

// Dispatch request
$router->dispatch($request);
