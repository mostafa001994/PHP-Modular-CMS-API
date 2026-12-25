<?php

declare(strict_types=1);

namespace App\Modules\Media\Models;

use JsonSerializable;

final class Media implements JsonSerializable
{
    public function __construct(
        private array $attributes
    ) {
    }

    // Get a single media attribute.
    public function getAttribute(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    // Get media ID.
    public function getId(): int|string|null
    {
        return $this->attributes['id'] ?? null;
    }

    // Check whether the media has an attribute.
    public function hasAttribute(string $key): bool
    {
        return array_key_exists($key, $this->attributes);
    }

    // Get all media attributes.
    public function toArray(): array
    {
        return $this->attributes;
    }

    // JSON serialization.
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}