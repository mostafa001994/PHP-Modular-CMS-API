<?php

declare(strict_types=1);

namespace App\Core\Http\Resources;

use JsonSerializable;

abstract class JsonResource implements JsonSerializable
{
    public function __construct(
        protected readonly mixed $resource
    ) {
    }

    abstract public function toArray(): array;

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
