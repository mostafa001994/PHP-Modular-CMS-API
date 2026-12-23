<?php

declare(strict_types=1);

namespace App\Modules\Access\Providers;

use App\Core\Application;
use App\Core\Providers\ServiceProvider;
use App\Modules\Access\Models\Permission;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Repositories\RolePermissionRepository;
use App\Modules\Access\Repositories\UserRoleRepository;
use App\Modules\Access\Services\PermissionService;
use App\Modules\Access\Services\RoleService;
use App\Modules\Access\Services\UserAccessService;

final class AccessServiceProvider implements ServiceProvider
{
    public function register(Application $app): void
    {
        $container = $app->container();

        $container->bind(Role::class, Role::class);
        $container->bind(Permission::class, Permission::class);

        $container->bind(
            UserRoleRepository::class,
            UserRoleRepository::class
        );

        $container->bind(
            RolePermissionRepository::class,
            RolePermissionRepository::class
        );

        $container->bind(
            RoleService::class,
            RoleService::class
        );

        $container->bind(
            PermissionService::class,
            PermissionService::class
        );

        $container->bind(
            UserAccessService::class,
            UserAccessService::class
        );
    }

    public function boot(Application $app): void
    {
    }
}
