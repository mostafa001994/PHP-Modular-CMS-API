<?php

declare(strict_types=1);

namespace App\Modules\Access\Services;

use App\Modules\Access\Models\Role;
use App\Modules\Access\Repositories\RolePermissionRepository;
use App\Modules\Access\Repositories\UserRoleRepository;
use App\Modules\User\Models\User;
use InvalidArgumentException;

final class RoleService
{
    private const SYSTEM_ROLES = [
        'super_admin',
        'admin',
        'editor',
        'author',
        'customer',
    ];

    public function __construct(
        private readonly Role $roleModel,
        private readonly UserRoleRepository $userRoleRepository,
        private readonly RolePermissionRepository $rolePermissionRepository,
        private readonly UserAccessService $userAccessService
    ) {
    }

    // Get all roles.
    public function getAll(): array
    {
        return $this->roleModel->all();
    }

    // Find role by ID.
    public function findById(int|string $id): ?Role
    {
        return $this->roleModel->find($id);
    }

    // Find role by slug.
    public function findBySlug(string $slug): ?Role
    {
        return $this->roleModel->findBySlug($slug);
    }

    // Create a role.
    public function create(array $data): Role
    {
        $slug = $data['slug'] ?? null;

        if (
            is_string($slug)
            && in_array($slug, self::SYSTEM_ROLES, true)
        ) {
            throw new InvalidArgumentException(
                'Reserved role slugs cannot be assigned.'
            );
        }

        return $this->roleModel->create($data);
    }

    // Create a system role through trusted application code.
    public function createSystemRole(array $data): Role
    {
        $slug = $data['slug'] ?? null;

        if (
            !is_string($slug)
            || !in_array($slug, self::SYSTEM_ROLES, true)
        ) {
            throw new InvalidArgumentException(
                'Invalid system role slug.'
            );
        }

        return $this->roleModel->create($data);
    }

    // Update a role.
    public function update(
        int|string $id,
        array $data,
        User $actor
    ): bool {
        $role = $this->findById($id);

        if ($role === null) {
            throw new InvalidArgumentException('Role not found.');
        }

        $currentSlug = $role->getAttribute('slug');
        $newSlug = $data['slug'] ?? null;

        if (
            array_key_exists('slug', $data)
            && in_array($newSlug, self::SYSTEM_ROLES, true)
            && $newSlug !== $currentSlug
        ) {
            throw new InvalidArgumentException(
                'Reserved role slugs cannot be assigned.'
            );
        }

        if (in_array($currentSlug, self::SYSTEM_ROLES, true)) {
            $this->ensureSuperAdminActor($actor);

            if (
                array_key_exists('slug', $data)
                && $newSlug !== $currentSlug
            ) {
                throw new InvalidArgumentException(
                    'System role slugs cannot be changed.'
                );
            }
        }

        return $role->update($data);
    }

    // Delete a role when it has no relations.
    public function delete(int|string $id): bool
    {
        $role = $this->findById($id);

        if ($role === null) {
            return false;
        }

        $slug = $role->getAttribute('slug');

        if (in_array($slug, self::SYSTEM_ROLES, true)) {
            throw new InvalidArgumentException(
                'System roles cannot be deleted.'
            );
        }

        if ($this->userRoleRepository->getUsers($id) !== []) {
            throw new InvalidArgumentException(
                'Role cannot be deleted while it is assigned to users.'
            );
        }

        if ($this->rolePermissionRepository->getPermissions($id) !== []) {
            throw new InvalidArgumentException(
                'Role cannot be deleted while it has assigned permissions.'
            );
        }

        return $role->delete();
    }

    // Assign a role to a user.
    public function assignToUser(
        int|string $userId,
        int|string $roleId
    ): bool {
        if ($this->findById($roleId) === null) {
            throw new InvalidArgumentException('Role not found.');
        }

        return $this->userRoleRepository->assign($userId, $roleId);
    }

    // Remove a role from a user.
    public function removeFromUser(
        int|string $userId,
        int|string $roleId
    ): bool {
        return $this->userRoleRepository->remove($userId, $roleId);
    }

    // Replace all roles assigned to a user.
    public function syncUserRoles(
        int|string $userId,
        array $roleIds
    ): void {
        foreach ($roleIds as $roleId) {
            if ($this->findById($roleId) === null) {
                throw new InvalidArgumentException(
                    "Role not found: {$roleId}"
                );
            }
        }

        $this->userRoleRepository->sync($userId, $roleIds);
    }

    // Get all roles assigned to a user.
    public function getUserRoles(int|string $userId): array
    {
        return $this->userRoleRepository->getRoles($userId);
    }

    // Check whether a user has a role.
    public function userHasRole(
        int|string $userId,
        int|string $roleId
    ): bool {
        return $this->userRoleRepository->exists($userId, $roleId);
    }

    // Ensure the actor is a super administrator.
    private function ensureSuperAdminActor(User $actor): void
    {
        if (!$this->userAccessService->hasRole($actor, 'super_admin')) {
            throw new InvalidArgumentException(
                'Only a super administrator can modify system roles.'
            );
        }
    }
}
