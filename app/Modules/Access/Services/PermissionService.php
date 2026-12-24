<?php

declare(strict_types=1);

namespace App\Modules\Access\Services;

use App\Modules\Access\Models\Permission;
use App\Modules\Access\Repositories\RolePermissionRepository;
use InvalidArgumentException;

final class PermissionService
{
    private const SYSTEM_PERMISSIONS = [
        'users.view',
        'users.create',
        'users.update',
        'users.delete',
        'roles.view',
        'roles.create',
        'roles.update',
        'roles.delete',
        'permissions.view',
        'permissions.create',
        'permissions.update',
        'permissions.delete',
        'posts.view',
        'posts.create',
        'posts.update',
        'posts.delete',
        'posts.publish',
        'media.view',
        'media.upload',
        'media.update',
        'media.delete',
    ];

    public function __construct(
        private readonly Permission $permissionModel,
        private readonly RolePermissionRepository $rolePermissionRepository
    ) {
    }

    // Get all permissions.
    public function getAll(): array
    {
        return $this->permissionModel->all();
    }

    // Find permission by ID.
    public function findById(int|string $id): ?Permission
    {
        return $this->permissionModel->find($id);
    }

    // Find permission by slug.
    public function findBySlug(string $slug): ?Permission
    {
        return $this->permissionModel->findBySlug($slug);
    }

    // Create a permission.
    public function create(array $data): Permission
    {
        return $this->permissionModel->create($data);
    }

    // Update a permission.
    public function update(int|string $id, array $data): bool
    {
        $permission = $this->findById($id);

        if ($permission === null) {
            throw new InvalidArgumentException(
                'Permission not found.'
            );
        }

        return $permission->update($data);
    }

    // Delete a permission when it has no relations.
    public function delete(int|string $id): bool
    {
        $permission = $this->findById($id);

        if ($permission === null) {
            return false;
        }

        $slug = $permission->getAttribute('slug');

        if (in_array($slug, self::SYSTEM_PERMISSIONS, true)) {
            throw new InvalidArgumentException(
                'System permissions cannot be deleted.'
            );
        }

        if ($this->rolePermissionRepository->getRoles($id) !== []) {
            throw new InvalidArgumentException(
                'Permission cannot be deleted while it is assigned to roles.'
            );
        }

        return $permission->delete();
    }

    // Assign a permission to a role.
    public function assignToRole(
        int|string $roleId,
        int|string $permissionId
    ): bool {
        if ($this->findById($permissionId) === null) {
            throw new InvalidArgumentException(
                'Permission not found.'
            );
        }

        return $this->rolePermissionRepository->assign(
            $roleId,
            $permissionId
        );
    }

    // Remove a permission from a role.
    public function removeFromRole(
        int|string $roleId,
        int|string $permissionId
    ): bool {
        return $this->rolePermissionRepository->remove(
            $roleId,
            $permissionId
        );
    }

    // Replace all permissions assigned to a role.
    public function syncRolePermissions(
        int|string $roleId,
        array $permissionIds
    ): void {
        foreach ($permissionIds as $permissionId) {
            if ($this->findById($permissionId) === null) {
                throw new InvalidArgumentException(
                    "Permission not found: {$permissionId}"
                );
            }
        }

        $this->rolePermissionRepository->sync(
            $roleId,
            $permissionIds
        );
    }

    // Get all permissions assigned to a role.
    public function getRolePermissions(int|string $roleId): array
    {
        return $this->rolePermissionRepository->getPermissions(
            $roleId
        );
    }

    // Check whether a role has a permission.
    public function roleHasPermission(
        int|string $roleId,
        int|string $permissionId
    ): bool {
        return $this->rolePermissionRepository->exists(
            $roleId,
            $permissionId
        );
    }
}

