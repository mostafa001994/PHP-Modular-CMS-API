<?php

declare(strict_types=1);

namespace App\Core\DTO;

use JsonSerializable;

abstract class DataTransferObject implements JsonSerializable
{
    public static function fromArray(array $data): static
    {
        return DTOFactory::create(static::class, $data);
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
