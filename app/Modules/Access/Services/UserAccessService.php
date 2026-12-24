<?php

declare(strict_types=1);

namespace App\Modules\Access\Services;

use App\Modules\Access\Models\Role;
use App\Modules\Access\Repositories\RolePermissionRepository;
use App\Modules\Access\Repositories\UserRoleRepository;
use App\Modules\User\Models\User;
use InvalidArgumentException;

final class UserAccessService
{
    private const SUPER_ADMIN_ROLE = 'super_admin';

    public function __construct(
        private readonly UserRoleRepository $userRoleRepository,
        private readonly RolePermissionRepository $rolePermissionRepository,
        private readonly Role $roleModel,
        private readonly User $userModel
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
        int|string $roleId,
        User $actor
    ): bool {
        $userId = $this->resolveUserId($user);
        $role = $this->roleModel->find($roleId);

        if ($role === null) {
            throw new InvalidArgumentException('Role not found.');
        }

        if ($role->getAttribute('slug') === self::SUPER_ADMIN_ROLE) {
            $this->ensureSuperAdminActor($actor);
        }

        return $this->userRoleRepository->assign(
            $userId,
            $roleId
        );
    }

    // Remove a role from a user.
    public function removeRole(
        User|int|string $user,
        int|string $roleId,
        User $actor
    ): bool {
        $userId = $this->resolveUserId($user);
        $role = $this->roleModel->find($roleId);

        if ($role === null) {
            throw new InvalidArgumentException('Role not found.');
        }

        if ($role->getAttribute('slug') === self::SUPER_ADMIN_ROLE) {
            $this->ensureSuperAdminActor($actor);
            $this->ensureSuperAdminCanBeRemoved($userId, $actor, $roleId);
        }

        return $this->userRoleRepository->remove(
            $userId,
            $roleId
        );
    }

    // Replace all roles assigned to a user.
    public function syncRoles(
        User|int|string $user,
        array $roleIds,
        User $actor
    ): void {
        $userId = $this->resolveUserId($user);

        $roleIds = array_values(array_unique(array_map(
            fn(mixed $id): int => $this->validateRoleId($id),
            $roleIds
        )));

        $superAdminRole = $this->roleModel->findBySlug(
            self::SUPER_ADMIN_ROLE
        );

        if ($superAdminRole !== null) {
            $superAdminRoleId = $superAdminRole->getId();

            $currentlyHasSuperAdmin = $this->userRoleRepository->exists(
                $userId,
                $superAdminRoleId
            );

            $willHaveSuperAdmin = in_array(
                (int) $superAdminRoleId,
                $roleIds,
                true
            );

            if ($willHaveSuperAdmin && !$currentlyHasSuperAdmin) {
                $this->ensureSuperAdminActor($actor);
            }

            if ($currentlyHasSuperAdmin && !$willHaveSuperAdmin) {
                $this->ensureSuperAdminActor($actor);

                $this->ensureSuperAdminCanBeRemoved(
                    $userId,
                    $actor,
                    $superAdminRoleId
                );
            }
        }

        foreach ($roleIds as $roleId) {
            if ($this->roleModel->find($roleId) === null) {
                throw new InvalidArgumentException(
                    "Role not found: {$roleId}"
                );
            }
        }

        $this->userRoleRepository->sync($userId, $roleIds);
    }

    // Ensure the actor is a super administrator.
    private function ensureSuperAdminActor(User $actor): void
    {
        if (!$this->hasRole($actor, self::SUPER_ADMIN_ROLE)) {
            throw new InvalidArgumentException(
                'Only a super administrator can manage the super_admin role.'
            );
        }
    }

    // Protect the current and last active super administrator.
    private function ensureSuperAdminCanBeRemoved(
        int|string $targetUserId,
        User $actor,
        int|string $roleId
    ): void {
        if ((string) $targetUserId === (string) $actor->getId()) {
            throw new InvalidArgumentException(
                'You cannot remove your own super_admin role.'
            );
        }

        $targetUser = $this->userModel->find($targetUserId);

        if (
            $targetUser !== null
            && $targetUser->getAttribute('status') === 'active'
            && $this->userRoleRepository->countActiveUsersByRole($roleId) <= 1
        ) {
            throw new InvalidArgumentException(
                'The last active super administrator cannot be removed.'
            );
        }
    }

    // Validate a role ID.
    private function validateRoleId(mixed $roleId): int
    {
        if (
            !is_int($roleId)
            && !(
                is_string($roleId)
                && ctype_digit($roleId)
            )
        ) {
            throw new InvalidArgumentException(
                'Every role ID must be a positive integer.'
            );
        }

        $validated = (int) $roleId;

        if ($validated < 1) {
            throw new InvalidArgumentException(
                'Every role ID must be a positive integer.'
            );
        }

        return $validated;
    }

    // Resolve and validate user ID.
    private function resolveUserId(User|int|string $user): int|string
    {
        $userId = $user instanceof User
            ? $user->getId()
            : $user;

        if ($userId === null || (int) $userId < 1) {
            throw new InvalidArgumentException(
                'A valid user ID is required.'
            );
        }

        return $userId;
    }
}
