<?php

declare(strict_types=1);

namespace App\Modules\User\Services;

use App\Modules\User\DTOs\CreateUserDTO;
use App\Modules\User\DTOs\UpdateUserDTO;
use App\Modules\User\DTOs\UserFilterDTO;
use App\Modules\User\Models\User;
use InvalidArgumentException;
use RuntimeException;

class UserService
{
    public function __construct(
        private readonly User $userModel
    ) {
    }

    // Get all users.
    public function getAll(): array
    {
        return $this->userModel->all();
    }

    // Find user by ID.
    public function findById(int|string $id): ?User
    {
        return $this->userModel->find($id);
    }

    // Find user by mobile.
    public function findByMobile(string $mobile): ?User
    {
        return $this->userModel->findByMobile($mobile);
    }

    // Find user by email.
    public function findByEmail(string $email): ?User
    {
        return $this->userModel->findByEmail($email);
    }

    // Create a new user.
    public function create(CreateUserDTO $dto): User
    {
        $data = $dto->toArray();

        $mobile = trim($dto->mobile);

        if ($this->mobileExists($mobile)) {
            throw new InvalidArgumentException(
                'This mobile number is already registered.'
            );
        }

        if ($dto->email !== null && $dto->email !== '') {
            if ($this->emailExists($dto->email)) {
                throw new InvalidArgumentException(
                    'This email address is already registered.'
                );
            }
        }

        $data['mobile'] = $mobile;

        return $this->userModel->create($data);
    }

    // Update an existing user.
    public function update(
        int|string $id,
        UpdateUserDTO $dto
    ): User {
        $user = $this->findById($id);

        if ($user === null) {
            throw new RuntimeException('User not found.');
        }

        $data = $dto->toArray();

        if (isset($data['mobile'])) {
            $data['mobile'] = trim($data['mobile']);

            $existingUser = $this->findByMobile(
                $data['mobile']
            );

            if (
                $existingUser !== null
                && (string) $existingUser->getId() !== (string) $id
            ) {
                throw new InvalidArgumentException(
                    'This mobile number is already registered.'
                );
            }
        }

        if (
            array_key_exists('email', $data)
            && $data['email'] !== null
            && $data['email'] !== ''
        ) {
            $existingUser = $this->findByEmail($data['email']);

            if (
                $existingUser !== null
                && (string) $existingUser->getId() !== (string) $id
            ) {
                throw new InvalidArgumentException(
                    'This email address is already registered.'
                );
            }
        }

        $user->update($data);

        return $user;
    }

    // Delete an existing user.
    public function delete(int|string $id): bool
    {
        $user = $this->findById($id);

        if ($user === null) {
            throw new RuntimeException('User not found.');
        }

        return $user->delete();
    }

    // Check whether a mobile number already exists.
    public function mobileExists(string $mobile): bool
    {
        return $this->findByMobile($mobile) !== null;
    }

    // Check whether an email already exists.
    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    // Get paginated users.
    public function paginate(UserFilterDTO $dto): array
    {
        return $this->userModel->paginate(
            $dto->per_page,
            $dto->page
        );
    }
}
