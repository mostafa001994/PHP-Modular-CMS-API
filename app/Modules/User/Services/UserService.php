<?php

declare(strict_types=1);

namespace App\Modules\User\Services;

use App\Modules\User\Models\User;
use RuntimeException;

class UserService
{
    public function __construct(
        private readonly User $userModel
    ) {
    }

    //Get all users.
    public function getAll(): array
    {
        return $this->userModel->all();
    }

    //Find user by ID.
    public function findById(int|string $id): ?User
    {
        return $this->userModel->find($id);
    }

    //Find user by mobile.
    public function findByMobile(string $mobile): ?User
    {
        return $this->userModel->findByMobile($mobile);
    }

    //Find user by email.
    public function findByEmail(string $email): ?User
    {
        return $this->userModel->findByEmail($email);
    }

    //Create a new user.
    public function create(array $data): User
    {
        return $this->userModel->create($data);
    }

    // Update an existing user.
    public function update(int|string $id, array $data): User
    {
        $user = $this->findById($id);

        if ($user === null) {
            throw new RuntimeException(
                'User not found.'
            );
        }

        $user->update($data);

        return $user;
    }

    // Delete an existing user.
    public function delete(int|string $id): bool
    {
        $user = $this->findById($id);

        if ($user === null) {
            throw new RuntimeException(
                'User not found.'
            );
        }

        return $user->delete();
    }

    //Check whether a mobile number already exists.
    public function mobileExists(string $mobile): bool
    {
        return $this->findByMobile($mobile) !== null;
    }

    //Check whether an email already exists.
    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }
}
