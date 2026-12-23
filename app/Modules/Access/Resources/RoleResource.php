<?php

declare(strict_types=1);

namespace App\Modules\Access\Resources;

use App\Modules\Access\Models\Role;

final class RoleResource
{
    public static function make(Role $role): array
    {
        return [
            'id' => $role->getId(),
            'name' => $role->getAttribute('name'),
            'slug' => $role->getAttribute('slug'),
            'description' => $role->getAttribute('description'),
            'created_at' => $role->getAttribute('created_at'),
            'updated_at' => $role->getAttribute('updated_at'),
        ];
    }

    public static function collection(array $roles): array
    {
        return array_map(
            static fn(Role $role): array => self::make($role),
            $roles
        );
    }
}
