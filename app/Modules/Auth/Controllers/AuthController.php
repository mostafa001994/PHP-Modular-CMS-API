<?php

declare(strict_types=1);

namespace App\Modules\Auth\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;

final class AuthController extends BaseController
{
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
}
