<?php

declare(strict_types=1);

namespace App\Modules\User\Resources;

use App\Core\Http\Resources\JsonResource;
use App\Modules\User\Models\User;
use InvalidArgumentException;

final class UserResource extends JsonResource
{
    public function toArray(): array
    {
        if (!$this->resource instanceof User) {
            throw new InvalidArgumentException(
                'UserResource requires a User model.'
            );
        }

        $userData = $this->resource->toArray();

        $allowedFields = [
            'id',
            'mobile',
            'full_name',
            'email',
            'birth_date',
            'gender',
            'avatar_path',
            'status',
            'mobile_verified_at',
            'last_login_at',
            'created_at',
            'updated_at',
        ];

        return array_intersect_key(
            $userData,
            array_flip($allowedFields)
        );
    }
}