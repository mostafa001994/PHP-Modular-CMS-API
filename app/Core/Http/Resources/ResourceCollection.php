<?php

declare(strict_types=1);

namespace App\Core\Http\Resources;

use InvalidArgumentException;
use JsonSerializable;

final class ResourceCollection implements JsonSerializable
{
    public function __construct(
        private readonly array $resources
    ) {
        foreach ($resources as $resource) {
            if (!$resource instanceof JsonResource) {
                throw new InvalidArgumentException(
                    'All collection items must be instances of JsonResource.'
                );
            }
        }
    }

    public function toArray(): array
    {
        return array_map(
            fn (JsonResource $resource): array => $resource->toArray(),
            $this->resources
        );
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
