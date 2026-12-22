<?php

declare(strict_types=1);

// Bootstrap application
$config = require dirname(__DIR__) . '/bootstrap/app.php';

// Set response headers
header('Content-Type: application/json; charset=utf-8');

// Set HTTP status code
http_response_code(200);

// API response
$response = [
    'success' => true,

    'message' => 'API is running.',

    'application' => [
        'name' => $config['name'],
        'version' => $config['version'],
        'environment' => $config['environment'],
    ],
];

echo json_encode(
    $response,
    JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
);