<?php

declare(strict_types=1);

namespace App\Modules\Access\Resources;

use App\Modules\Access\Models\Permission;

final class PermissionResource
{
    public static function make(Permission $permission): array
    {
        return [
            'id' => $permission->getId(),
            'name' => $permission->getAttribute('name'),
            'slug' => $permission->getAttribute('slug'),
            'description' => $permission->getAttribute('description'),
            'created_at' => $permission->getAttribute('created_at'),
            'updated_at' => $permission->getAttribute('updated_at'),
        ];
    }

    public static function collection(array $permissions): array
    {
        return array_map(
            static fn(Permission $permission): array =>
                self::make($permission),
            $permissions
        );
    }
}
