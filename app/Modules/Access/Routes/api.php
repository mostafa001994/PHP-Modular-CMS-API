<?php

declare(strict_types=1);

use App\Modules\Auth\Middleware\AuthMiddleware;
use App\Modules\Access\Middleware\RoleMiddleware;
use App\Modules\Access\Middleware\PermissionMiddleware;
use App\Modules\Access\Services\UserAccessService;

// Authentication middleware
$authMiddleware = $app->make(AuthMiddleware::class);

// Access service
$accessService = $app->make(UserAccessService::class);

// Role middleware
$adminMiddleware = new RoleMiddleware(
    $accessService,
    'admin'
);

// Permission middleware
$deleteUsersMiddleware = new PermissionMiddleware(
    $accessService,
    'users.delete'
);

// Example: Admin-only route
$router->get(
    '/admin/dashboard',
    [$controller, 'dashboard'],
    [
        $authMiddleware,
        $adminMiddleware,
    ]
);

// Example: Permission-protected route
$router->delete(
    '/users/{id}',
    [$controller, 'destroy'],
    [
        $authMiddleware,
        $deleteUsersMiddleware,
    ]
);