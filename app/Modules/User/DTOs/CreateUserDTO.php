<?php

declare(strict_types=1);

namespace App\Modules\User\DTOs;

use App\Core\DTO\DataTransferObject;

final class CreateUserDTO extends DataTransferObject
{
    public function __construct(
        public readonly string $mobile,
        public readonly ?string $full_name = null,
        public readonly ?string $email = null,
        public readonly ?string $password = null
    ) {
    }
}
