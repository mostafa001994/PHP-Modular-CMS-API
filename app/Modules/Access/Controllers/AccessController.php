<?php

declare(strict_types=1);

namespace App\Modules\Access\Controllers;

use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Modules\Access\Services\UserAccessService;

final class AccessController
{
    public function __construct(
        private readonly UserAccessService $accessService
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
                'user' => [
                    'id' => $user->getId(),
                    'mobile' => $user->getAttribute('mobile'),
                    'full_name' => $user->getAttribute('full_name'),
                    'email' => $user->getAttribute('email'),
                    'status' => $user->getAttribute('status'),
                    'mobile_verified_at' => $user->getAttribute(
                        'mobile_verified_at'
                    ),
                ],
                'roles' => $this->accessService->getRoles($user),
                'permissions' => $this->accessService->getPermissions($user),
            ],
            message: 'Access information retrieved successfully.'
        );
    }
}