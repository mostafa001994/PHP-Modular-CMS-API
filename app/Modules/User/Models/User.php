<?php

declare(strict_types=1);

namespace App\Modules\User\Models;

use App\Core\Database\DatabaseManager;
use InvalidArgumentException;
use JsonSerializable;
use RuntimeException;

class User implements JsonSerializable
{
    private const TABLE = 'users';

    private const FILLABLE = [
        'mobile',
        'full_name',
        'password',
        'email',
        'birth_date',
        'gender',
        'avatar_path',
        'status',
        'is_admin',
        'mobile_verified_at',
        'last_login_at',
    ];

    private array $attributes;

    public function __construct(
        private readonly DatabaseManager $database,
        array $attributes = []
    ) {
        $this->attributes = $attributes;
    }

    //Find user by ID.
    public function find(int|string $id): ?self
    {
        $user = $this->database
            ->table(self::TABLE)
            ->find($id);

        return $user === null
            ? null
            : new self($this->database, $user);
    }

    //Find user by mobile number.
    public function findByMobile(string $mobile): ?self
    {
        $user = $this->database
            ->table(self::TABLE)
            ->where('mobile', trim($mobile))
            ->first();

        return $user === null
            ? null
            : new self($this->database, $user);
    }

    //Find user by email.
    public function findByEmail(string $email): ?self
    {
        $user = $this->database
            ->table(self::TABLE)
            ->where('email', trim($email))
            ->first();

        return $user === null
            ? null
            : new self($this->database, $user);
    }

    //Get all users.
    public function all(): array
    {
        $users = $this->database
            ->table(self::TABLE)
            ->orderBy('id', 'DESC')
            ->get();

        return array_map(
            fn(array $user): self =>
                new self($this->database, $user),
            $users
        );
    }

    //Create a new user.
    public function create(array $data): self
    {
        $data = $this->prepareData($data);

        if (
            !isset($data['mobile'])
            || trim((string) $data['mobile']) === ''
        ) {
            throw new InvalidArgumentException(
                'Mobile number is required.'
            );
        }

        $id = $this->database
            ->table(self::TABLE)
            ->insert($data);

        if ($id === false || $id === '') {
            throw new RuntimeException(
                'Failed to create user.'
            );
        }

        $user = $this->find($id);

        if ($user === null) {
            throw new RuntimeException(
                'User was created but could not be retrieved.'
            );
        }

        return $user;
    }

    //Update current user.
    public function update(array $data): bool
    {
        $id = $this->attributes['id'] ?? null;

        if ($id === null) {
            throw new RuntimeException(
                'Cannot update a user without an ID.'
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

    //Delete current user.
    public function delete(): bool
    {
        $id = $this->attributes['id'] ?? null;

        if ($id === null) {
            throw new RuntimeException(
                'Cannot delete a user without an ID.'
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

    //Get a single attribute.
    public function getAttribute(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    //Get user ID.
    public function getId(): int|string|null
    {
        return $this->attributes['id'] ?? null;
    }

    //Get password hash for authentication.
    public function getPasswordHash(): ?string
    {
        return $this->attributes['password_hash'] ?? null;
    }

    //Check whether the user has an attribute.
    public function hasAttribute(string $key): bool
    {
        return array_key_exists($key, $this->attributes);
    }

    //Prepare and validate input data.
    private function prepareData(array $data): array
    {
        $prepared = [];

        foreach ($data as $key => $value) {
            if (!in_array($key, self::FILLABLE, true)) {
                throw new InvalidArgumentException(
                    "Field is not fillable: {$key}"
                );
            }

            if ($key === 'password') {
                if ($value === null || $value === '') {
                    continue;
                }

                if (!is_string($value)) {
                    throw new InvalidArgumentException(
                        'Password must be a string.'
                    );
                }

                $prepared['password_hash'] = password_hash(
                    $value,
                    PASSWORD_DEFAULT
                );

                continue;
            }

            if ($key === 'mobile' && is_string($value)) {
                $value = trim($value);
            }

            if ($key === 'email' && is_string($value)) {
                $value = trim($value);

                if ($value === '') {
                    $value = null;
                }
            }

            $prepared[$key] = $value;
        }

        return $prepared;
    }

    //Convert model to an array without password hash.
    public function toArray(): array
    {
        $data = $this->attributes;

        unset($data['password_hash']);

        return $data;
    }

    //JSON serialization.
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }



    // Get paginated users.
    public function paginate(int $perPage = 10, int $page = 1): array
    {
        $result = $this->database
            ->table('users')
            ->orderBy('id', 'DESC')
            ->paginate($perPage, $page);

        $result['data'] = array_map(
            fn(array $attributes): User => new self(
                $this->database,
                $attributes
            ),
            $result['data']
        );

        return $result;
    }


}
