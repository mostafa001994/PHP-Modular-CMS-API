<?php

declare(strict_types=1);

namespace App\Core\Http;

class JsonResponse
{
    public static function send(
        array $data,
        int $statusCode = 200
    ): never {
        http_response_code($statusCode);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_PRETTY_PRINT
            | JSON_THROW_ON_ERROR
        );

        exit;
    }
}
