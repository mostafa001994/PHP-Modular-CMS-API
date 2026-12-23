<?php

declare(strict_types=1);

namespace App\Modules\Access\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Modules\Access\Services\RoleService;
use App\Modules\Access\Services\UserAccessService;
use App\Modules\User\Services\UserService;
use InvalidArgumentException;

final class UserRoleController extends BaseController
{
    public function __construct(
        private readonly UserService $userService,
        private readonly RoleService $roleService,
        private readonly UserAccessService $accessService
    ) {
    }

    // Get all roles assigned to a user.
    public function index(
        Request $request,
        array $params
    ): never {
        $userId = $params['id'] ?? null;

        if ($userId === null) {
            JsonResponse::error(
                message: 'User ID is required.',
                statusCode: 400
            );
        }

        $user = $this->userService->findById($userId);

        if ($user === null) {
            JsonResponse::error(
                message: 'User not found.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            data: [
                'user' => [
                    'id' => $user->getId(),
                    'mobile' => $user->getAttribute('mobile'),
                    'full_name' => $user->getAttribute('full_name'),
                ],
                'roles' => $this->accessService->getRoles($user),
            ],
            message: 'User roles retrieved successfully.'
        );
    }

    // Assign a role to a user.
    public function assign(
        Request $request,
        array $params
    ): never {
        $userId = $params['id'] ?? null;
        $roleId = $params['roleId'] ?? null;

        if ($userId === null || $roleId === null) {
            JsonResponse::error(
                message: 'User ID and role ID are required.',
                statusCode: 400
            );
        }

        if ($this->userService->findById($userId) === null) {
            JsonResponse::error(
                message: 'User not found.',
                statusCode: 404
            );
        }

        if ($this->roleService->findById($roleId) === null) {
            JsonResponse::error(
                message: 'Role not found.',
                statusCode: 404
            );
        }

        try {
            $this->accessService->assignRole($userId, $roleId);
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        }

        JsonResponse::success(
            message: 'Role assigned to user successfully.',
            statusCode: 201
        );
    }

    // Remove a role from a user.
    public function remove(
        Request $request,
        array $params
    ): never {
        $userId = $params['id'] ?? null;
        $roleId = $params['roleId'] ?? null;

        if ($userId === null || $roleId === null) {
            JsonResponse::error(
                message: 'User ID and role ID are required.',
                statusCode: 400
            );
        }

        if ($this->userService->findById($userId) === null) {
            JsonResponse::error(
                message: 'User not found.',
                statusCode: 404
            );
        }

        if ($this->roleService->findById($roleId) === null) {
            JsonResponse::error(
                message: 'Role not found.',
                statusCode: 404
            );
        }

        $removed = $this->accessService->removeRole(
            $userId,
            $roleId
        );

        if (!$removed) {
            JsonResponse::error(
                message: 'Role is not assigned to this user.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            message: 'Role removed from user successfully.'
        );
    }

    // Replace all roles assigned to a user.
    public function sync(
        Request $request,
        array $params
    ): never {
        $userId = $params['id'] ?? null;

        if ($userId === null) {
            JsonResponse::error(
                message: 'User ID is required.',
                statusCode: 400
            );
        }

        if ($this->userService->findById($userId) === null) {
            JsonResponse::error(
                message: 'User not found.',
                statusCode: 404
            );
        }

        $roleIds = $request->input('role_ids', []);

        if (!is_array($roleIds)) {
            JsonResponse::error(
                message: 'Role IDs must be an array.',
                statusCode: 422
            );
        }

        foreach ($roleIds as $roleId) {
            if (
                !is_int($roleId)
                && !(
                    is_string($roleId)
                    && ctype_digit($roleId)
                )
            ) {
                JsonResponse::error(
                    message: 'Every role ID must be a positive integer.',
                    statusCode: 422
                );
            }

            if ((int) $roleId < 1) {
                JsonResponse::error(
                    message: 'Every role ID must be a positive integer.',
                    statusCode: 422
                );
            }

            if ($this->roleService->findById($roleId) === null) {
                JsonResponse::error(
                    message: "Role not found: {$roleId}",
                    statusCode: 404
                );
            }
        }

        try {
            $this->accessService->syncRoles($userId, $roleIds);
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        }

        JsonResponse::success(
            data: [
                'roles' => $this->accessService->getRoles($userId),
            ],
            message: 'User roles synchronized successfully.'
        );
    }
}
