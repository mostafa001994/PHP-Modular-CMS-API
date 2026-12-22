<?php

declare(strict_types=1);

namespace App\Core\Http;

use InvalidArgumentException;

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

    public static function paginated(
        mixed $data,
        array $pagination,
        string $message = 'Data retrieved successfully.',
        int $statusCode = 200
    ): never {
        $requiredFields = [
            'current_page',
            'per_page',
            'total',
            'last_page',
        ];

        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $pagination)) {
                throw new InvalidArgumentException(
                    "Missing pagination field: {$field}"
                );
            }
        }

        self::success(
            data: $data,
            message: $message,
            statusCode: $statusCode,
            meta: [
                'current_page' => $pagination['current_page'],
                'per_page' => $pagination['per_page'],
                'total' => $pagination['total'],
                'last_page' => $pagination['last_page'],
            ]
        );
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
