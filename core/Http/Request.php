<?php

declare(strict_types=1);

namespace App\Core\Http;

class Request
{
    private array $jsonData = [];

    public function __construct()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (str_contains($contentType, 'application/json')) {
            $input = file_get_contents('php://input');

            if ($input !== false && $input !== '') {
                $data = json_decode($input, true);

                if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                    $this->jsonData = $data;
                }
            }
        }
    }

    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        $path = parse_url($uri, PHP_URL_PATH);

        if (!is_string($path) || $path === '') {
            return '/';
        }

        return '/' . trim($path, '/');
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $_GET;
        }

        return $_GET[$key] ?? $default;
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        $data = array_merge($_POST, $this->jsonData);

        if ($key === null) {
            return $data;
        }

        return $data[$key] ?? $default;
    }

    public function header(string $key, mixed $default = null): mixed
    {
        $headers = function_exists('getallheaders')
            ? getallheaders()
            : [];

        foreach ($headers as $name => $value) {
            if (strtolower($name) === strtolower($key)) {
                return $value;
            }
        }

        return $default;
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
