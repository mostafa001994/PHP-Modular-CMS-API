<?php

declare(strict_types=1);

namespace App\Modules\Auth\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Modules\Auth\Services\AuthService;

final class AuthController extends BaseController
{
    public function __construct(
        private readonly AuthService $authService
    ) {
    }

    public function me(Request $request): never
    {
        $user = $request->user();

        if ($user === null) {
            JsonResponse::error(
                message: 'Unauthenticated.',
                statusCode: 401
            );
        }

        JsonResponse::success(
            data: [
                'id' => $user->getId(),
                'mobile' => $user->getAttribute('mobile'),
                'full_name' => $user->getAttribute('full_name'),
                'email' => $user->getAttribute('email'),
                'status' => $user->getAttribute('status'),
                'mobile_verified_at' => $user->getAttribute(
                    'mobile_verified_at'
                ),
            ],
            message: 'Authenticated user retrieved successfully.'
        );
    }

    public function logout(Request $request): never
    {
        $accessToken = $request->accessToken();

        if ($accessToken === null) {
            JsonResponse::error(
                message: 'Unauthenticated.',
                statusCode: 401
            );
        }

        $revoked = $this->authService->logout(
            (int) $accessToken['id']
        );

        if (!$revoked) {
            JsonResponse::error(
                message: 'Could not revoke access token.',
                statusCode: 500
            );
        }

        JsonResponse::success(
            data: null,
            message: 'You have successfully logged out.'
        );
    }

    public function logoutAll(Request $request): never
    {
        $user = $request->user();

        if ($user === null) {
            JsonResponse::error(
                message: 'Unauthenticated.',
                statusCode: 401
            );
        }

        $revokedTokens = $this->authService->logoutAll(
            $user->getId()
        );

        JsonResponse::success(
            data: [
                'revoked_tokens' => $revokedTokens,
            ],
            message: 'You have successfully logged out from all devices.'
        );
    }
}