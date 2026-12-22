<?php

declare(strict_types=1);

namespace App\Modules\User\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Http\Resources\ResourceCollection;
use App\Modules\User\DTOs\UserFilterDTO;
use App\Modules\User\Models\User;
use App\Modules\User\Requests\StoreUserRequest;
use App\Modules\User\Requests\UpdateUserRequest;
use App\Modules\User\Resources\UserResource;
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
        $filterDTO = UserFilterDTO::fromQuery(
            $request->query()
        );

        $result = $this->userService->paginate($filterDTO);

        $users = new ResourceCollection(
            array_map(
                fn(User $user): UserResource => new UserResource($user),
                $result['data']
            )
        );

        JsonResponse::paginated(
            data: $users,
            pagination: $result,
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
            data: new UserResource($user),
            message: 'User retrieved successfully.'
        );
    }

    // Create a new user.
    public function store(Request $request): never
    {
        $formRequest = new StoreUserRequest($request);

        try {
            $user = $this->userService->create(
                $formRequest->toDTO()
            );
        } catch (InvalidArgumentException $exception) {
            JsonResponse::error(
                message: $exception->getMessage(),
                statusCode: 422
            );
        }

        JsonResponse::success(
            data: new UserResource($user),
            message: 'User created successfully.',
            statusCode: 201
        );
    }

    // Update an existing user.
    public function update(
        Request $request,
        array $parameters
    ): never {
        $formRequest = new UpdateUserRequest($request);

        if ($formRequest->validated() === []) {
            JsonResponse::error(
                message: 'No data provided for update.',
                statusCode: 422
            );
        }

        try {
            $user = $this->userService->update(
                $parameters['id'],
                $formRequest->toDTO()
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
            data: new UserResource($user),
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
