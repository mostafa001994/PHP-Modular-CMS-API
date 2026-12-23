<?php

declare(strict_types=1);

namespace App\Modules\Auth\Middleware;

use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Middleware\MiddlewareInterface;
use App\Modules\Auth\Services\TokenService;
use App\Modules\User\Services\UserService;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly TokenService $tokenService,
        private readonly UserService $userService
    ) {
    }

    public function handle(
        Request $request,
        callable $next
    ): mixed {
        $authorization = $request->header('Authorization');

        if (!is_string($authorization)) {
            JsonResponse::error(
                message: 'Unauthenticated.',
                statusCode: 401
            );
        }

        if (
            preg_match(
                '/^Bearer\s+([a-f0-9]{64})$/i',
                trim($authorization),
                $matches
            ) !== 1
        ) {
            JsonResponse::error(
                message: 'Invalid authentication token.',
                statusCode: 401
            );
        }

        $token = $this->tokenService->findValidToken(
            $matches[1]
        );

        if ($token === null) {
            JsonResponse::error(
                message: 'Invalid or expired authentication token.',
                statusCode: 401
            );
        }

        $user = $this->userService->findById(
            $token['user_id']
        );

        if ($user === null) {
            JsonResponse::error(
                message: 'User associated with this token was not found.',
                statusCode: 401
            );
        }

        if ($user->getAttribute('status') !== 'active') {
            JsonResponse::error(
                message: 'Your account is not active.',
                statusCode: 403
            );
        }

        $request->setUser($user);
        $request->setAccessToken($token);

        return $next($request);
    }
}
