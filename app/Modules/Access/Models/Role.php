<?php

declare(strict_types=1);

namespace App\Modules\Access\Models;

use App\Core\Database\DatabaseManager;
use InvalidArgumentException;
use JsonSerializable;
use RuntimeException;

class Role implements JsonSerializable
{
    private const TABLE = 'roles';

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

    // Find role by ID.
    public function find(int|string $id): ?self
    {
        $role = $this->database
            ->table(self::TABLE)
            ->find($id);

        return $role === null
            ? null
            : new self($this->database, $role);
    }

    // Find role by slug.
    public function findBySlug(string $slug): ?self
    {
        $role = $this->database
            ->table(self::TABLE)
            ->where('slug', trim($slug))
            ->first();

        return $role === null
            ? null
            : new self($this->database, $role);
    }

    // Get all roles.
    public function all(): array
    {
        $roles = $this->database
            ->table(self::TABLE)
            ->orderBy('id', 'DESC')
            ->get();

        return array_map(
            fn(array $role): self =>
                new self($this->database, $role),
            $roles
        );
    }

    // Create a new role.
    public function create(array $data): self
    {
        $data = $this->prepareData($data);

        if (
            !isset($data['name'])
            || trim((string) $data['name']) === ''
        ) {
            throw new InvalidArgumentException(
                'Role name is required.'
            );
        }

        if (
            !isset($data['slug'])
            || trim((string) $data['slug']) === ''
        ) {
            throw new InvalidArgumentException(
                'Role slug is required.'
            );
        }

        $id = $this->database
            ->table(self::TABLE)
            ->insert($data);

        if ($id === false || $id === '') {
            throw new RuntimeException(
                'Failed to create role.'
            );
        }

        $role = $this->find($id);

        if ($role === null) {
            throw new RuntimeException(
                'Role was created but could not be retrieved.'
            );
        }

        return $role;
    }

    // Update current role.
    public function update(array $data): bool
    {
        $id = $this->attributes['id'] ?? null;

        if ($id === null) {
            throw new RuntimeException(
                'Cannot update a role without an ID.'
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

    // Delete current role.
    public function delete(): bool
    {
        $id = $this->attributes['id'] ?? null;

        if ($id === null) {
            throw new RuntimeException(
                'Cannot delete a role without an ID.'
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

    // Get role ID.
    public function getId(): int|string|null
    {
        return $this->attributes['id'] ?? null;
    }

    // Check whether the role has an attribute.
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
