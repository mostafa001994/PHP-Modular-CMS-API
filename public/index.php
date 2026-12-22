<?php

declare(strict_types=1);

use App\Core\Http\JsonResponse;

// Bootstrap application
$config = require dirname(__DIR__) . '/bootstrap/app.php';

// Load HTTP response class
require_once dirname(__DIR__) . '/core/Http/JsonResponse.php';

// Send API response
JsonResponse::send([
    'success' => true,

    'message' => 'API is running.',

    'application' => [
        'name' => $config['name'],
        'version' => $config['version'],
        'environment' => $config['environment'],
    ],
]);