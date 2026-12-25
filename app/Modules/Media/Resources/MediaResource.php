<?php

declare(strict_types=1);

namespace App\Modules\Media\Resources;

use App\Core\Http\Resources\JsonResource;
use App\Modules\Media\Models\Media;
use InvalidArgumentException;

final class MediaResource extends JsonResource
{
    public function toArray(): array
    {
        if (!$this->resource instanceof Media) {
            throw new InvalidArgumentException(
                'MediaResource requires a Media model.'
            );
        }

        $data = $this->resource->toArray();

        $allowedFields = [
            'id',
            'original_name',
            'mime_type',
            'extension',
            'size',
            'title',
            'alt_text',
            'description',
            'uploaded_by',
            'created_at',
            'updated_at',
        ];

        return array_intersect_key(
            $data,
            array_flip($allowedFields)
        );
    }
}