<?php

declare(strict_types=1);

namespace App\Modules\Access\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Modules\Access\Requests\StoreRoleRequest;
use App\Modules\Access\Requests\UpdateRoleRequest;
use App\Modules\Access\Resources\RoleResource;
use App\Modules\Access\Services\RoleService;
use InvalidArgumentException;

final class RoleController extends BaseController
{
    public function __construct(
        private readonly RoleService $roleService
    ) {
    }

    // Get all roles.
    public function index(Request $request): never
    {
        $roles = $this->roleService->getAll();

        JsonResponse::success(
            data: RoleResource::collection($roles),
            message: 'Roles retrieved successfully.'
        );
    }

    // Get a role by ID.
    public function show(
        Request $request,
        array $parameters
    ): never {
        $role = $this->roleService->findById(
            $parameters['id']
        );

        if ($role === null) {
            JsonResponse::error(
                message: 'Role not found.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            data: RoleResource::make($role),
            message: 'Role retrieved successfully.'
        );
    }

    // Create a new role.
    public function store(Request $request): never
    {
        $formRequest = new StoreRoleRequest($request);

        try {
            $role = $this->roleService->create(
                $formRequest->validated()
            );
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        }

        JsonResponse::success(
            data: RoleResource::make($role),
            message: 'Role created successfully.',
            statusCode: 201
        );
    }

    // Update an existing role.
    public function update(
        Request $request,
        array $parameters
    ): never {
        $formRequest = new UpdateRoleRequest($request);
        $data = $formRequest->validated();

        if ($data === []) {
            JsonResponse::error(
                message: 'No data provided for update.',
                statusCode: 422
            );
        }

        try {
            $this->roleService->update(
                $parameters['id'],
                $data,
                $request->user()
            );
        } catch (InvalidArgumentException $exception) {
            $statusCode = match ($exception->getMessage()) {
                'Role not found.' => 404,
                'Only a super administrator can modify system roles.' => 403,
                'System role slugs cannot be changed.' => 422,
                default => 422,
            };

            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: $statusCode
            );
        }

        $role = $this->roleService->findById(
            $parameters['id']
        );

        if ($role === null) {
            JsonResponse::error(
                message: 'Role not found.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            data: RoleResource::make($role),
            message: 'Role updated successfully.'
        );
    }

    // Delete an existing role.
    public function destroy(
        Request $request,
        array $parameters
    ): never {
        try {
            $deleted = $this->roleService->delete(
                $parameters['id']
            );
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 409
            );
        }

        if (!$deleted) {
            JsonResponse::error(
                message: 'Role not found.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            message: 'Role deleted successfully.'
        );
    }
}
