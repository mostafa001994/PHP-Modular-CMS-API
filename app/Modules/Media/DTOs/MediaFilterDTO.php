<?php

declare(strict_types=1);

namespace App\Modules\Media\DTOs;

use App\Core\DTO\DataTransferObject;
use InvalidArgumentException;

final class MediaFilterDTO extends DataTransferObject
{
    public readonly int $page;

    public readonly int $per_page;

    public readonly ?string $type;

    public readonly ?string $mime_type;

    public readonly ?string $search;

    public function __construct(
        int $page = 1,
        int $per_page = 15,
        ?string $type = null,
        ?string $mime_type = null,
        ?string $search = null
    ) {
        $this->page = max(1, $page);
        $this->per_page = max(1, min(100, $per_page));

        if (
            $type !== null
            && !in_array($type, ['image', 'video', 'document'], true)
        ) {
            throw new InvalidArgumentException(
                'Type must be image, video or document.'
            );
        }

        if (
            $mime_type !== null
            && (
                strlen($mime_type) > 150
                || preg_match(
                    '/^[a-zA-Z0-9.+-]+\/[a-zA-Z0-9.+-]+$/',
                    $mime_type
                ) !== 1
            )
        ) {
            throw new InvalidArgumentException(
                'The MIME type format is invalid.'
            );
        }

        if ($search !== null && strlen($search) > 100) {
            throw new InvalidArgumentException(
                'Search must not exceed 100 bytes.'
            );
        }

        $this->type = $type;
        $this->mime_type = $mime_type;
        $this->search = $search;
    }

    // Create filters from query parameters.
    public static function fromQuery(array $query): self
    {
        return new self(
            page: self::normalizeInteger(
                $query['page'] ?? null,
                1
            ),
            per_page: self::normalizeInteger(
                $query['per_page'] ?? null,
                15
            ),
            type: self::normalizeString(
                $query['type'] ?? null
            ),
            mime_type: self::normalizeString(
                $query['mime_type'] ?? null
            ),
            search: self::normalizeString(
                $query['search'] ?? null
            )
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

        $result = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        return $result === false ? $default : $result;
    }

    // Normalize a string query parameter.
    private static function normalizeString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}