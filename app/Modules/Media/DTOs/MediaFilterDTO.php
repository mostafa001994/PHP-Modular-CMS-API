<?php

declare(strict_types=1);

namespace App\Modules\Media\DTOs;

use App\Core\DTO\DataTransferObject;

final class MediaFilterDTO extends DataTransferObject
{
    public readonly int $page;

    public readonly int $per_page;

    public function __construct(
        int $page = 1,
        int $per_page = 15
    ) {
        $this->page = max(1, $page);
        $this->per_page = max(1, min(100, $per_page));
    }

    public static function fromQuery(array $query): self
    {
        return new self(
            page: self::normalizeInteger($query['page'] ?? null, 1),
            per_page: self::normalizeInteger($query['per_page'] ?? null, 15)
        );
    }

    // Normalize an integer query parameter.
    private static function normalizeInteger(
        mixed $value,
        int $default
    ): int {
        if (!is_int($value) && !is_string($value)) {
            return $default;
        }

        $result = filter_var($value, FILTER_VALIDATE_INT);

        return $result === false ? $default : $result;
    }
}