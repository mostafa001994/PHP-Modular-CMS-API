<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Database\SeederInterface;
use App\Modules\Access\Services\PermissionService;
use App\Modules\Access\Services\RoleService;

return new class implements SeederInterface {
    public function run(Application $app): void
    {
        $roleService = $app->make(RoleService::class);
        $permissionService = $app->make(PermissionService::class);

        $roles = [
            'super_admin' => [
                'name' => 'Super Admin',
                'description' => 'Full system access.',
            ],
            'admin' => [
                'name' => 'Admin',
                'description' => 'System administration.',
            ],
            'editor' => [
                'name' => 'Editor',
                'description' => 'Content management and publishing.',
            ],
            'author' => [
                'name' => 'Author',
                'description' => 'Create and manage own content.',
            ],
            'customer' => [
                'name' => 'Customer',
                'description' => 'Regular customer account.',
            ],
        ];

        $permissions = [
            'users.view' => [
                'name' => 'View Users',
                'description' => 'View users.',
            ],
            'users.create' => [
                'name' => 'Create Users',
                'description' => 'Create users.',
            ],
            'users.update' => [
                'name' => 'Update Users',
                'description' => 'Update users.',
            ],
            'users.delete' => [
                'name' => 'Delete Users',
                'description' => 'Delete users.',
            ],
            'roles.view' => [
                'name' => 'View Roles',
                'description' => 'View roles.',
            ],
            'roles.create' => [
                'name' => 'Create Roles',
                'description' => 'Create roles.',
            ],
            'roles.update' => [
                'name' => 'Update Roles',
                'description' => 'Update roles.',
            ],
            'roles.delete' => [
                'name' => 'Delete Roles',
                'description' => 'Delete roles.',
            ],
            'permissions.view' => [
                'name' => 'View Permissions',
                'description' => 'View permissions.',
            ],
            'permissions.create' => [
                'name' => 'Create Permissions',
                'description' => 'Create permissions.',
            ],
            'permissions.update' => [
                'name' => 'Update Permissions',
                'description' => 'Update permissions.',
            ],
            'permissions.delete' => [
                'name' => 'Delete Permissions',
                'description' => 'Delete permissions.',
            ],
            'posts.view' => [
                'name' => 'View Posts',
                'description' => 'View posts.',
            ],
            'posts.create' => [
                'name' => 'Create Posts',
                'description' => 'Create posts.',
            ],
            'posts.update' => [
                'name' => 'Update Posts',
                'description' => 'Update posts.',
            ],
            'posts.delete' => [
                'name' => 'Delete Posts',
                'description' => 'Delete posts.',
            ],
            'posts.publish' => [
                'name' => 'Publish Posts',
                'description' => 'Publish posts.',
            ],
            'media.view' => [
                'name' => 'View Media',
                'description' => 'View media files.',
            ],
            'media.upload' => [
                'name' => 'Upload Media',
                'description' => 'Upload media files.',
            ],
            'media.update' => [
                'name' => 'Update Media',
                'description' => 'Update media files.',
            ],
            'media.delete' => [
                'name' => 'Delete Media',
                'description' => 'Delete media files.',
            ],
        ];

        $roleModels = [];

        foreach ($roles as $slug => $data) {
            $role = $roleService->findBySlug($slug);

            if ($role === null) {
                $role = $roleService->createSystemRole([
                    'name' => $data['name'],
                    'slug' => $slug,
                    'description' => $data['description'],
                ]);
            }

            $roleModels[$slug] = $role;
        }

        $permissionModels = [];

        foreach ($permissions as $slug => $data) {
            $permission = $permissionService->findBySlug($slug);

            if ($permission === null) {
                $permission = $permissionService->createSystemPermission([
                    'name' => $data['name'],
                    'slug' => $slug,
                    'description' => $data['description'],
                ]);
            }

            $permissionModels[$slug] = $permission;
        }

        $allPermissions = array_keys($permissionModels);

        $rolePermissions = [
            'super_admin' => $allPermissions,

            'admin' => [
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
                'roles.view',
                'permissions.view',
                'posts.view',
                'posts.create',
                'posts.update',
                'posts.delete',
                'posts.publish',
                'media.view',
                'media.upload',
                'media.update',
                'media.delete',
            ],

            'editor' => [
                'posts.view',
                'posts.create',
                'posts.update',
                'posts.publish',
                'media.view',
                'media.upload',
            ],

            'author' => [
                'posts.view',
                'posts.create',
                'posts.update',
                'media.view',
                'media.upload',
            ],

            'customer' => [],
        ];

        foreach ($rolePermissions as $roleSlug => $permissionSlugs) {
            $roleId = $roleModels[$roleSlug]->getId();

            foreach ($permissionSlugs as $permissionSlug) {
                $permissionId = $permissionModels[$permissionSlug]->getId();

                $permissionService->assignToRole(
                    $roleId,
                    $permissionId
                );
            }
        }
    }
};