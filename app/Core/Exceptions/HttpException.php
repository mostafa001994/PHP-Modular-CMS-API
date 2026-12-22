<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use RuntimeException;

class HttpException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $statusCode = 500
    ) {
        parent::__construct($message);

        if ($statusCode < 400 || $statusCode > 599) {
            throw new \InvalidArgumentException(
                'HTTP status code must be between 400 and 599.'
            );
        }
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }
}
