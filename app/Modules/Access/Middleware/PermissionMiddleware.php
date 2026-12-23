<?php

declare(strict_types=1);

namespace App\Modules\Access\Middleware;

use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Middleware\MiddlewareInterface;
use App\Modules\Access\Services\UserAccessService;
use InvalidArgumentException;

final class PermissionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly UserAccessService $accessService,
        private readonly string $permissionSlug
    ) {
        if (trim($permissionSlug) === '') {
            throw new InvalidArgumentException(
                'Permission slug cannot be empty.'
            );
        }
    }

    // Check whether the authenticated user has the required permission.
    public function handle(
        Request $request,
        callable $next
    ): mixed {
        $user = $request->user();

        if ($user === null) {
            JsonResponse::error(
                message: 'Unauthenticated.',
                statusCode: 401
            );
        }

        if (
            !$this->accessService->hasPermission(
                $user,
                $this->permissionSlug
            )
        ) {
            JsonResponse::error(
                message: 'You do not have the required permission.',
                statusCode: 403
            );
        }

        return $next($request);
    }
}
