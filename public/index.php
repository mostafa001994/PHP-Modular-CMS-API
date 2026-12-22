<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

http_response_code(200);

$response = [
    'success' => true,
    'message' => 'PHP Modular CMS API is running.',
];

echo json_encode(
    $response,
    JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
);