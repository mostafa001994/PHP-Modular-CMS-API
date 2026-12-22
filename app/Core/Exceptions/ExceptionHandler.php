<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use App\Core\Http\JsonResponse;
use App\Core\Validation\ValidationException;
use ErrorException;
use Throwable;

class ExceptionHandler
{
    public function __construct(
        private readonly bool $debug = false
    ) {
    }

    public function register(): void
    {
        set_error_handler([$this, 'handleError']);

        set_exception_handler([$this, 'handleException']);

        register_shutdown_function([$this, 'handleShutdown']);
    }

    public function handleError(
        int $severity,
        string $message,
        string $file,
        int $line
    ): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        throw new ErrorException(
            $message,
            0,
            $severity,
            $file,
            $line
        );
    }


    public function handleException(Throwable $exception): void
    {
        $statusCode = 500;
        $message = 'Internal server error.';
        $errors = null;

        if ($exception instanceof ValidationException) {
            $statusCode = 422;
            $message = $exception->getMessage();
            $errors = $exception->errors();
        } elseif ($exception instanceof HttpException) {
            $statusCode = $exception->statusCode();
            $message = $exception->getMessage();
        }

        $response = [
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ];

        if ($this->debug) {
            $response['debug'] = [
                'exception' => get_class($exception),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTrace(),
            ];
        }

        JsonResponse::send($response, $statusCode);
    }


    public function handleShutdown(): void
    {
        $error = error_get_last();

        if ($error === null) {
            return;
        }

        $fatalErrors = [
            E_ERROR,
            E_PARSE,
            E_CORE_ERROR,
            E_COMPILE_ERROR,
            E_USER_ERROR,
        ];

        if (!in_array($error['type'], $fatalErrors, true)) {
            return;
        }

        $exception = new ErrorException(
            $error['message'],
            0,
            $error['type'],
            $error['file'],
            $error['line']
        );

        $this->handleException($exception);
    }
}
