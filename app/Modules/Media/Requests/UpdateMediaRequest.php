<?php

declare(strict_types=1);

namespace App\Modules\Media\Requests;

use App\Core\Http\Request;
use InvalidArgumentException;

final class UpdateMediaRequest
{
    private array $validatedData;

    public function __construct(Request $request)
    {
        $data = $request->input();

        if (!is_array($data) || $data === []) {
            throw new InvalidArgumentException(
                'At least one metadata field is required.'
            );
        }

        $allowedFields = [
            'title',
            'alt_text',
            'description',
        ];

        foreach ($data as $key => $value) {
            if (!in_array($key, $allowedFields, true)) {
                throw new InvalidArgumentException(
                    "Unsupported field: {$key}"
                );
            }

            if ($value !== null && !is_string($value)) {
                throw new InvalidArgumentException(
                    "{$key} must be a string or null."
                );
            }
        }

        $limits = [
            'title' => 190,
            'alt_text' => 255,
        ];

        foreach ($limits as $field => $limit) {
            if (
                isset($data[$field])
                && strlen($data[$field]) > $limit
            ) {
                throw new InvalidArgumentException(
                    "{$field} must not exceed {$limit} bytes."
                );
            }
        }

        $this->validatedData = $data;
    }

    // Get validated metadata.
    public function validated(): array
    {
        return $this->validatedData;
    }
}
