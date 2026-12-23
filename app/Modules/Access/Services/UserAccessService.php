<?php

declare(strict_types=1);

namespace App\Modules\Access\Services;

use App\Modules\Access\Repositories\RolePermissionRepository;
use App\Modules\Access\Repositories\UserRoleRepository;
use App\Modules\User\Models\User;
use InvalidArgumentException;

final class UserAccessService
{
    public function __construct(
        private readonly UserRoleRepository $userRoleRepository,
        private readonly RolePermissionRepository $rolePermissionRepository
    ) {
    }

    // Get all roles assigned to a user.
    public function getRoles(User|int|string $user): array
    {
        $userId = $this->resolveUserId($user);

        return $this->userRoleRepository->getRoles($userId);
    }

    // Check whether a user has a role by slug.
    public function hasRole(
        User|int|string $user,
        string $roleSlug
    ): bool {
        foreach ($this->getRoles($user) as $role) {
            if (($role['slug'] ?? null) === $roleSlug) {
                return true;
            }
        }

        return false;
    }

    // Get all permissions assigned to a user through their roles.
    public function getPermissions(User|int|string $user): array
    {
        $permissions = [];

        foreach ($this->getRoles($user) as $role) {
            $roleId = $role['id'] ?? null;

            if ($roleId === null) {
                continue;
            }

            foreach (
                $this->rolePermissionRepository->getPermissions($roleId)
                as $permission
            ) {
                $permissionId = $permission['id'] ?? null;

                if ($permissionId === null) {
                    continue;
                }

                $permissions[$permissionId] = $permission;
            }
        }

        return array_values($permissions);
    }

    // Check whether a user has a permission by slug.
    public function hasPermission(
        User|int|string $user,
        string $permissionSlug
    ): bool {
        foreach ($this->getPermissions($user) as $permission) {
            if (($permission['slug'] ?? null) === $permissionSlug) {
                return true;
            }
        }

        return false;
    }

    // Assign a role to a user.
    public function assignRole(
        User|int|string $user,
        int|string $roleId
    ): bool {
        return $this->userRoleRepository->assign(
            $this->resolveUserId($user),
            $roleId
        );
    }

    // Remove a role from a user.
    public function removeRole(
        User|int|string $user,
        int|string $roleId
    ): bool {
        return $this->userRoleRepository->remove(
            $this->resolveUserId($user),
            $roleId
        );
    }

    // Replace all roles assigned to a user.
    public function syncRoles(
        User|int|string $user,
        array $roleIds
    ): void {
        $this->userRoleRepository->sync(
            $this->resolveUserId($user),
            $roleIds
        );
    }

    // Resolve and validate user ID.
    private function resolveUserId(User|int|string $user): int|string
    {
        if ($user instanceof User) {
            $userId = $user->getId();
        } else {
            $userId = $user;
        }

        if ($userId === null || (int) $userId < 1) {
            throw new InvalidArgumentException(
                'A valid user ID is required.'
            );
        }

        return $userId;
    }
}
