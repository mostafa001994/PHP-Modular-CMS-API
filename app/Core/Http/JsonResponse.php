<?php

declare(strict_types=1);

namespace App\Core\Http;

class JsonResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'Request completed successfully.',
        int $statusCode = 200,
        ?array $meta = null
    ): never {
        self::send([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
        ], $statusCode);
    }

    public static function error(
        string $message = 'An error occurred.',
        int $statusCode = 400,
        mixed $errors = null
    ): never {
        self::send([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ], $statusCode);
    }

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
