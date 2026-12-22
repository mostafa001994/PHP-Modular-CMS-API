<?php

declare(strict_types=1);

namespace App\Modules\User\DTOs;

use App\Core\DTO\DataTransferObject;
use InvalidArgumentException;

final class UpdateUserDTO extends DataTransferObject
{
    private const ALLOWED_FIELDS = [
        'mobile',
        'full_name',
        'email',
        'password',
        'birth_date',
        'gender',
        'avatar_path',
        'status',
    ];

    private array $providedFields = [];

    public function __construct(
        public readonly ?string $mobile = null,
        public readonly ?string $full_name = null,
        public readonly ?string $email = null,
        public readonly ?string $password = null,
        public readonly ?string $birth_date = null,
        public readonly ?string $gender = null,
        public readonly ?string $avatar_path = null,
        public readonly ?string $status = null
    ) {
    }

    public static function fromArray(array $data): static
    {
        $unknownFields = array_diff(
            array_keys($data),
            self::ALLOWED_FIELDS
        );

        if ($unknownFields !== []) {
            throw new InvalidArgumentException(
                'Unknown DTO fields: ' . implode(', ', $unknownFields)
            );
        }

        $dto = new self(
            mobile: $data['mobile'] ?? null,
            full_name: $data['full_name'] ?? null,
            email: $data['email'] ?? null,
            password: $data['password'] ?? null,
            birth_date: $data['birth_date'] ?? null,
            gender: $data['gender'] ?? null,
            avatar_path: $data['avatar_path'] ?? null,
            status: $data['status'] ?? null
        );

        $dto->providedFields = array_keys($data);

        return $dto;
    }

    public function toArray(): array
    {
        $data = [];

        foreach ($this->providedFields as $field) {
            $data[$field] = $this->{$field};
        }

        return $data;
    }
}
