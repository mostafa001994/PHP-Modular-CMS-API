<?php

declare(strict_types=1);

namespace App\Modules\Access\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Modules\Access\Requests\StorePermissionRequest;
use App\Modules\Access\Requests\UpdatePermissionRequest;
use App\Modules\Access\Resources\PermissionResource;
use App\Modules\Access\Services\PermissionService;
use InvalidArgumentException;

final class PermissionController extends BaseController
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {
    }

    // Get all permissions.
    public function index(Request $request): never
    {
        $permissions = $this->permissionService->getAll();

        JsonResponse::success(
            data: PermissionResource::collection($permissions),
            message: 'Permissions retrieved successfully.'
        );
    }

    // Get a permission by ID.
    public function show(
        Request $request,
        array $params
    ): never {
        $id = $params['id'] ?? null;

        if ($id === null) {
            JsonResponse::error(
                message: 'Permission ID is required.',
                statusCode: 400
            );
        }

        $permission = $this->permissionService->findById($id);

        if ($permission === null) {
            JsonResponse::error(
                message: 'Permission not found.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            data: PermissionResource::make($permission),
            message: 'Permission retrieved successfully.'
        );
    }

    // Create a new permission.
    public function store(Request $request): never
    {
        $formRequest = new StorePermissionRequest($request);

        try {
            $permission = $this->permissionService->create(
                $formRequest->validated()
            );
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        }

        JsonResponse::success(
            data: PermissionResource::make($permission),
            message: 'Permission created successfully.',
            statusCode: 201
        );
    }

    // Update an existing permission.
    public function update(
        Request $request,
        array $params
    ): never {
        $id = $params['id'] ?? null;

        if ($id === null) {
            JsonResponse::error(
                message: 'Permission ID is required.',
                statusCode: 400
            );
        }

        $formRequest = new UpdatePermissionRequest($request);
        $data = $formRequest->validated();

        if ($data === []) {
            JsonResponse::error(
                message: 'At least one field is required.',
                statusCode: 422
            );
        }

        try {
            $this->permissionService->update(
                $id,
                $data,
                $request->user()
            );

        } catch (InvalidArgumentException $exception) {
            $statusCode = match ($exception->getMessage()) {
                'Permission not found.' => 404,
                'Only a super administrator can modify system permissions.' => 403,
                'System permission slugs cannot be changed.' => 422,
                default => 422,
            };

            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: $statusCode
            );
        }

        $permission = $this->permissionService->findById($id);

        if ($permission === null) {
            JsonResponse::error(
                message: 'Permission not found.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            data: PermissionResource::make($permission),
            message: 'Permission updated successfully.'
        );
    }

    // Delete a permission.
    public function destroy(
        Request $request,
        array $params
    ): never {
        $id = $params['id'] ?? null;

        if ($id === null) {
            JsonResponse::error(
                message: 'Permission ID is required.',
                statusCode: 400
            );
        }

        try {
            $deleted = $this->permissionService->delete($id);
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 409
            );
        }

        if (!$deleted) {
            JsonResponse::error(
                message: 'Permission not found.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            message: 'Permission deleted successfully.'
        );
    }
}

