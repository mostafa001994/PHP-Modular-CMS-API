<?php

declare(strict_types=1);

namespace App\Modules\Access\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Modules\Access\Resources\PermissionResource;
use App\Modules\Access\Services\PermissionService;
use App\Modules\Access\Services\RoleService;
use InvalidArgumentException;

final class RolePermissionController extends BaseController
{
    public function __construct(
        private readonly RoleService $roleService,
        private readonly PermissionService $permissionService
    ) {
    }

    // Get all permissions assigned to a role.
    public function index(
        Request $request,
        array $params
    ): never {
        $roleId = $params['id'] ?? null;

        if ($roleId === null) {
            JsonResponse::error(
                message: 'Role ID is required.',
                statusCode: 400
            );
        }

        $role = $this->roleService->findById($roleId);

        if ($role === null) {
            JsonResponse::error(
                message: 'Role not found.',
                statusCode: 404
            );
        }

        $permissions = $this->permissionService->getRolePermissions(
            $roleId
        );

        JsonResponse::success(
            data: [
                'role' => [
                    'id' => $role->getId(),
                    'name' => $role->getAttribute('name'),
                    'slug' => $role->getAttribute('slug'),
                ],
                'permissions' => $permissions,
            ],
            message: 'Role permissions retrieved successfully.'
        );
    }

    // Assign a permission to a role.
    public function assign(
        Request $request,
        array $params
    ): never {
        $roleId = $params['id'] ?? null;
        $permissionId = $params['permissionId'] ?? null;

        if ($roleId === null || $permissionId === null) {
            JsonResponse::error(
                message: 'Role ID and permission ID are required.',
                statusCode: 400
            );
        }

        if ($this->roleService->findById($roleId) === null) {
            JsonResponse::error(
                message: 'Role not found.',
                statusCode: 404
            );
        }

        try {
            $this->permissionService->assignToRoleByActor(
                $roleId,
                $permissionId,
                $request->user()
            );

        } catch (InvalidArgumentException $exception) {
            $statusCode = match ($exception->getMessage()) {
                'Role not found.' => 404,
                'Permission not found.' => 404,
                'Only a super administrator can modify system permissions.' => 403,
                'Super administrator permissions cannot be modified.' => 403,
                default => 422,
            };

            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: $statusCode
            );
        }

        JsonResponse::success(
            message: 'Permission assigned to role successfully.',
            statusCode: 201
        );
    }

    // Remove a permission from a role.
    public function remove(
        Request $request,
        array $params
    ): never {
        $roleId = $params['id'] ?? null;
        $permissionId = $params['permissionId'] ?? null;

        if ($roleId === null || $permissionId === null) {
            JsonResponse::error(
                message: 'Role ID and permission ID are required.',
                statusCode: 400
            );
        }

        if ($this->roleService->findById($roleId) === null) {
            JsonResponse::error(
                message: 'Role not found.',
                statusCode: 404
            );
        }

        if ($this->permissionService->findById($permissionId) === null) {
            JsonResponse::error(
                message: 'Permission not found.',
                statusCode: 404
            );
        }

        try {
            $removed = $this->permissionService->removeFromRoleByActor(
                $roleId,
                $permissionId,
                $request->user()
            );
        } catch (InvalidArgumentException $exception) {
            $statusCode = match ($exception->getMessage()) {
                'Only a super administrator can modify system permissions.' => 403,
                'Super administrator permissions cannot be modified.' => 403,
                default => 422,
            };

            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: $statusCode
            );
        }

        if (!$removed) {
            JsonResponse::error(
                message: 'Permission is not assigned to this role.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            message: 'Permission removed from role successfully.'
        );
    }

    // Replace all permissions assigned to a role.
    public function sync(
        Request $request,
        array $params
    ): never {
        $roleId = $params['id'] ?? null;

        if ($roleId === null) {
            JsonResponse::error(
                message: 'Role ID is required.',
                statusCode: 400
            );
        }

        if ($this->roleService->findById($roleId) === null) {
            JsonResponse::error(
                message: 'Role not found.',
                statusCode: 404
            );
        }

        $permissionIds = $request->input('permission_ids', []);

        if (!is_array($permissionIds)) {
            JsonResponse::error(
                message: 'Permission IDs must be an array.',
                statusCode: 422
            );
        }

        foreach ($permissionIds as $permissionId) {
            if (
                !is_int($permissionId)
                && !(
                    is_string($permissionId)
                    && ctype_digit($permissionId)
                )
            ) {
                JsonResponse::error(
                    message: 'Every permission ID must be a positive integer.',
                    statusCode: 422
                );
            }

            if ((int) $permissionId < 1) {
                JsonResponse::error(
                    message: 'Every permission ID must be a positive integer.',
                    statusCode: 422
                );
            }
        }

        try {
            $this->permissionService->syncRolePermissionsByActor(
                $roleId,
                $permissionIds,
                $request->user()
            );
        } catch (InvalidArgumentException $exception) {
            $statusCode = match ($exception->getMessage()) {
                'Role not found.' => 404,
                'Permission not found.' => 404,
                'Only a super administrator can modify system permissions.' => 403,
                'Super administrator permissions cannot be modified.' => 403,
                default => 422,
            };

            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: $statusCode
            );
        }

        JsonResponse::success(
            data: [
                'permissions' => $this->permissionService
                    ->getRolePermissions($roleId),
            ],
            message: 'Role permissions synchronized successfully.'
        );
    }
}
