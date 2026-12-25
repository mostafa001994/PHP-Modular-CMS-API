
<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Modules\User\Models\User;

class Request
{
    private array $jsonData = [];

    private array $headers = [];

    private ?User $authenticatedUser = null;

    private ?array $currentAccessToken = null;

    public function __construct()
    {
        $this->headers = $this->loadHeaders();

        if ($this->isJson()) {
            $this->parseJsonInput();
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

    public function query(
        ?string $key = null,
        mixed $default = null
    ): mixed {
        if ($key === null) {
            return $_GET;
        }

        return $_GET[$key] ?? $default;
    }

    public function input(
        ?string $key = null,
        mixed $default = null
    ): mixed {
        $data = array_merge($_POST, $this->jsonData);

        if ($key === null) {
            return $data;
        }

        return $data[$key] ?? $default;
    }

    public function all(): array
    {
        return $this->input();
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->input());
    }

    // Get a single uploaded file.
    public function file(string $key): ?array
    {
        $file = $_FILES[$key] ?? null;

        return is_array($file) ? $file : null;
    }

    // Get all uploaded files.
    public function files(): array
    {
        return $_FILES;
    }

    public function isJson(): bool
    {
        $contentType = $this->header('Content-Type', '');

        return is_string($contentType)
            && str_contains(strtolower($contentType), 'application/json');
    }

    public function header(
        string $key,
        mixed $default = null
    ): mixed {
        foreach ($this->headers as $name => $value) {
            if (strcasecmp($name, $key) === 0) {
                return $value;
            }
        }

        return $default;
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public function setUser(User $user): void
    {
        $this->authenticatedUser = $user;
    }

    public function user(): ?User
    {
        return $this->authenticatedUser;
    }

    public function setAccessToken(array $token): void
    {
        $this->currentAccessToken = $token;
    }

    public function accessToken(): ?array
    {
        return $this->currentAccessToken;
    }

    private function parseJsonInput(): void
    {
        $content = file_get_contents('php://input');

        if ($content === false || trim($content) === '') {
            return;
        }

        try {
            $data = json_decode(
                $content,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (is_array($data)) {
                $this->jsonData = $data;
            }
        } catch (\JsonException) {
            $this->jsonData = [];
        }
    }

    private function loadHeaders(): array
    {
        if (function_exists('getallheaders')) {
            $headers = getallheaders();

            if (is_array($headers)) {
                return $headers;
            }
        }

        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(
                    ' ',
                    '-',
                    ucwords(strtolower(str_replace('_', ' ', substr($key, 5))))
                );

                $headers[$name] = $value;
            }
        }

        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['Content-Type'] = $_SERVER['CONTENT_TYPE'];
        }

        if (isset($_SERVER['CONTENT_LENGTH'])) {
            $headers['Content-Length'] = $_SERVER['CONTENT_LENGTH'];
        }

        return $headers;
    }
}

