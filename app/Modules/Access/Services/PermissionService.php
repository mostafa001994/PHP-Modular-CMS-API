<?php

declare(strict_types=1);

namespace App\Modules\Access\Services;

use App\Modules\Access\Models\Permission;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Repositories\RolePermissionRepository;
use App\Modules\User\Models\User;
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

    private const SYSTEM_ROLES = [
        'super_admin',
        'admin',
        'editor',
        'author',
        'customer',
    ];

    public function __construct(
        private readonly Permission $permissionModel,
        private readonly Role $roleModel,
        private readonly RolePermissionRepository $rolePermissionRepository,
        private readonly UserAccessService $userAccessService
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
        $slug = $data['slug'] ?? null;

        if (
            is_string($slug)
            && in_array($slug, self::SYSTEM_PERMISSIONS, true)
        ) {
            throw new InvalidArgumentException(
                'Reserved permission slugs cannot be assigned.'
            );
        }

        return $this->permissionModel->create($data);
    }

    // Create a system permission through trusted application code.
    public function createSystemPermission(array $data): Permission
    {
        $slug = $data['slug'] ?? null;

        if (
            !is_string($slug)
            || !in_array($slug, self::SYSTEM_PERMISSIONS, true)
        ) {
            throw new InvalidArgumentException(
                'Invalid system permission slug.'
            );
        }

        return $this->permissionModel->create($data);
    }

    // Update a permission.
    public function update(
        int|string $id,
        array $data,
        User $actor
    ): bool {
        $permission = $this->findById($id);

        if ($permission === null) {
            throw new InvalidArgumentException(
                'Permission not found.'
            );
        }

        $currentSlug = $permission->getAttribute('slug');
        $newSlug = $data['slug'] ?? null;

        if (
            array_key_exists('slug', $data)
            && in_array($newSlug, self::SYSTEM_PERMISSIONS, true)
            && $newSlug !== $currentSlug
        ) {
            throw new InvalidArgumentException(
                'Reserved permission slugs cannot be assigned.'
            );
        }

        if (in_array($currentSlug, self::SYSTEM_PERMISSIONS, true)) {
            $this->ensureSuperAdminActor($actor);

            if (
                array_key_exists('slug', $data)
                && $newSlug !== $currentSlug
            ) {
                throw new InvalidArgumentException(
                    'System permission slugs cannot be changed.'
                );
            }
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

    // Assign a permission to a role through an authorized actor.
    public function assignToRoleByActor(
        int|string $roleId,
        int|string $permissionId,
        User $actor
    ): bool {
        $this->ensureRolePermissionManagementAllowed(
            $roleId,
            $actor
        );

        return $this->assignToRole($roleId, $permissionId);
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

    // Remove a permission from a role through an authorized actor.
    public function removeFromRoleByActor(
        int|string $roleId,
        int|string $permissionId,
        User $actor
    ): bool {
        $this->ensureRolePermissionManagementAllowed(
            $roleId,
            $actor
        );

        return $this->removeFromRole($roleId, $permissionId);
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

    // Replace role permissions through an authorized actor.
    public function syncRolePermissionsByActor(
        int|string $roleId,
        array $permissionIds,
        User $actor
    ): void {
        $this->ensureRolePermissionManagementAllowed(
            $roleId,
            $actor
        );

        $this->syncRolePermissions($roleId, $permissionIds);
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

    // Protect system role permission assignments.
    private function ensureRolePermissionManagementAllowed(
        int|string $roleId,
        User $actor
    ): void {
        $role = $this->roleModel->find($roleId);

        if ($role === null) {
            throw new InvalidArgumentException('Role not found.');
        }

        $slug = $role->getAttribute('slug');

        if ($slug === 'super_admin') {
            throw new InvalidArgumentException(
                'Super administrator permissions cannot be modified.'
            );
        }

        if (in_array($slug, self::SYSTEM_ROLES, true)) {
            $this->ensureSuperAdminActor($actor);
        }
    }

    // Ensure the actor is a super administrator.
    private function ensureSuperAdminActor(User $actor): void
    {
        if (!$this->userAccessService->hasRole($actor, 'super_admin')) {
            throw new InvalidArgumentException(
                'Only a super administrator can modify system permissions.'
            );
        }
    }
}
