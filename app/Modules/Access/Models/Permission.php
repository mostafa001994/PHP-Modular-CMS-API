<?php

declare(strict_types=1);

namespace App\Modules\Access\Models;

use App\Core\Database\DatabaseManager;
use InvalidArgumentException;
use JsonSerializable;
use RuntimeException;

class Permission implements JsonSerializable
{
    private const TABLE = 'permissions';

    private const FILLABLE = [
        'name',
        'slug',
        'description',
    ];

    private array $attributes;

    public function __construct(
        private readonly DatabaseManager $database,
        array $attributes = []
    ) {
        $this->attributes = $attributes;
    }

    // Find permission by ID.
    public function find(int|string $id): ?self
    {
        $permission = $this->database
            ->table(self::TABLE)
            ->find($id);

        return $permission === null
            ? null
            : new self($this->database, $permission);
    }

    // Find permission by slug.
    public function findBySlug(string $slug): ?self
    {
        $permission = $this->database
            ->table(self::TABLE)
            ->where('slug', trim($slug))
            ->first();

        return $permission === null
            ? null
            : new self($this->database, $permission);
    }

    // Get all permissions.
    public function all(): array
    {
        $permissions = $this->database
            ->table(self::TABLE)
            ->orderBy('id', 'DESC')
            ->get();

        return array_map(
            fn(array $permission): self =>
                new self($this->database, $permission),
            $permissions
        );
    }

    // Create a new permission.
    public function create(array $data): self
    {
        $data = $this->prepareData($data);

        if (
            !isset($data['name'])
            || trim((string) $data['name']) === ''
        ) {
            throw new InvalidArgumentException(
                'Permission name is required.'
            );
        }

        if (
            !isset($data['slug'])
            || trim((string) $data['slug']) === ''
        ) {
            throw new InvalidArgumentException(
                'Permission slug is required.'
            );
        }

        $id = $this->database
            ->table(self::TABLE)
            ->insert($data);

        if ($id === false || $id === '') {
            throw new RuntimeException(
                'Failed to create permission.'
            );
        }

        $permission = $this->find($id);

        if ($permission === null) {
            throw new RuntimeException(
                'Permission was created but could not be retrieved.'
            );
        }

        return $permission;
    }

    // Update current permission.
    public function update(array $data): bool
    {
        $id = $this->attributes['id'] ?? null;

        if ($id === null) {
            throw new RuntimeException(
                'Cannot update a permission without an ID.'
            );
        }

        $data = $this->prepareData($data);

        if ($data === []) {
            throw new InvalidArgumentException(
                'No valid fields provided for update.'
            );
        }

        $data['updated_at'] = date('Y-m-d H:i:s');

        $this->database
            ->table(self::TABLE)
            ->where('id', $id)
            ->update($data);

        $this->attributes = array_merge(
            $this->attributes,
            $data
        );

        return true;
    }

    // Delete current permission.
    public function delete(): bool
    {
        $id = $this->attributes['id'] ?? null;

        if ($id === null) {
            throw new RuntimeException(
                'Cannot delete a permission without an ID.'
            );
        }

        $deleted = $this->database
            ->table(self::TABLE)
            ->where('id', $id)
            ->delete();

        if ($deleted > 0) {
            $this->attributes = [];

            return true;
        }

        return false;
    }

    // Get a single attribute.
    public function getAttribute(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    // Get permission ID.
    public function getId(): int|string|null
    {
        return $this->attributes['id'] ?? null;
    }

    // Check whether the permission has an attribute.
    public function hasAttribute(string $key): bool
    {
        return array_key_exists($key, $this->attributes);
    }

    // Prepare and validate input data.
    private function prepareData(array $data): array
    {
        $prepared = [];

        foreach ($data as $key => $value) {
            if (!in_array($key, self::FILLABLE, true)) {
                throw new InvalidArgumentException(
                    "Field is not fillable: {$key}"
                );
            }

            if (
                in_array($key, ['name', 'slug'], true)
                && is_string($value)
            ) {
                $value = trim($value);

                if ($value === '') {
                    throw new InvalidArgumentException(
                        ucfirst($key) . ' cannot be empty.'
                    );
                }
            }

            $prepared[$key] = $value;
        }

        return $prepared;
    }

    // Convert model to an array.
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
