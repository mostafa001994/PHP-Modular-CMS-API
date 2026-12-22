<?php

declare(strict_types=1);

use App\Core\Http\JsonResponse;
use App\Core\Http\Request;

// Bootstrap application
$config = require dirname(__DIR__) . '/bootstrap/app.php';

// Load HTTP classes
require_once dirname(__DIR__) . '/core/Http/JsonResponse.php';
require_once dirname(__DIR__) . '/core/Http/Request.php';

// Create request instance
$request = new Request();

// Send response
JsonResponse::send([
    'success' => true,

    'message' => 'API is running.',

    'application' => [
        'name' => $config['name'],
        'version' => $config['version'],
        'environment' => $config['environment'],
    ],

    'request' => [
        'method' => $request->method(),
        'path' => $request->path(),
        'ip' => $request->ip(),
    ],
]);
