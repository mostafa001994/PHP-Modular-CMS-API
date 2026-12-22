<?php

declare(strict_types=1);

namespace App\Modules\User\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Validation\Validator;
use App\Modules\User\Services\UserService;
use InvalidArgumentException;
use RuntimeException;

class UserController extends BaseController
{
    public function __construct(
        private readonly UserService $userService
    ) {
    }

    // Get all users.
    public function index(Request $request): never
    {
        JsonResponse::success(
            data: $this->userService->getAll(),
            message: 'Users retrieved successfully.'
        );
    }

    // Get a user by ID.
    public function show(
        Request $request,
        array $parameters
    ): never {
        $user = $this->userService->findById(
            $parameters['id']
        );

        if ($user === null) {
            JsonResponse::error(
                message: 'User not found.',
                statusCode: 404
            );
        }

        JsonResponse::success(
            data: $user,
            message: 'User retrieved successfully.'
        );
    }

    // Create a new user.
    public function store(Request $request): never
    {
        $validator = Validator::make(
            $request->input(),
            [
                'mobile' => 'required|min:10|max:20',
                'full_name' => 'min:3|max:150',
                'email' => 'email|max:190',
                'password' => 'min:8|max:255',
            ]
        );

        $data = $validator->validated();

        try {
            $user = $this->userService->create($data);
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        }

        JsonResponse::success(
            data: $user,
            message: 'User created successfully.',
            statusCode: 201
        );
    }

    // Update an existing user.
    public function update(
        Request $request,
        array $parameters
    ): never {
        $validator = Validator::make(
            $request->input(),
            [
                'mobile' => 'min:10|max:20',
                'full_name' => 'min:3|max:150',
                'email' => 'email|max:190',
                'password' => 'min:8|max:255',
            ]
        );

        $data = $validator->validated();

        if ($data === []) {
            JsonResponse::error(
                message: 'No data provided for update.',
                statusCode: 422
            );
        }

        try {
            $user = $this->userService->update(
                $parameters['id'],
                $data
            );
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() === 'User not found.') {
                JsonResponse::error(
                    message: 'User not found.',
                    statusCode: 404
                );
            }

            throw $exception;
        }

        JsonResponse::success(
            data: $user,
            message: 'User updated successfully.'
        );
    }

    // Delete an existing user.
    public function destroy(
        Request $request,
        array $parameters
    ): never {
        try {
            $this->userService->delete(
                $parameters['id']
            );
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() === 'User not found.') {
                JsonResponse::error(
                    message: 'User not found.',
                    statusCode: 404
                );
            }

            throw $exception;
        }

        JsonResponse::success(
            message: 'User deleted successfully.'
        );
    }
}
