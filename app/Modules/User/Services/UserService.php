<?php

declare(strict_types=1);

namespace App\Modules\User\Services;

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

    // Create a new user.
    public function create(array $data): User
    {
        $mobile = trim((string) ($data['mobile'] ?? ''));

        if ($this->mobileExists($mobile)) {
            throw new InvalidArgumentException(
                'This mobile number is already registered.'
            );
        }

        if (!empty($data['email'])) {
            if ($this->emailExists((string) $data['email'])) {
                throw new InvalidArgumentException(
                    'This email address is already registered.'
                );
            }
        }

        return $this->userModel->create($data);
    }


    // Update an existing user.
    public function update(int|string $id, array $data): User
    {
        $user = $this->findById($id);

        if ($user === null) {
            throw new RuntimeException('User not found.');
        }

        if (isset($data['mobile'])) {
            $existingUser = $this->findByMobile(
                (string) $data['mobile']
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

        if (!empty($data['email'])) {
            $existingUser = $this->findByEmail(
                (string) $data['email']
            );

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
}
