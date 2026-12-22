<?php

declare(strict_types=1);

namespace App\Modules\User\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Validation\Validator;
use App\Modules\User\Services\UserService;

class UserController extends BaseController
{
    public function __construct(
        private readonly UserService $userService
    ) {
    }

    public function index(Request $request): never
    {
        $users = $this->userService->getAll();

        JsonResponse::success(
            data: $users,
            message: 'Users retrieved successfully.'
        );
    }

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

        if ($this->userService->mobileExists($data['mobile'])) {
            JsonResponse::error(
                message: 'This mobile number is already registered.',
                statusCode: 422,
                errors: [
                    'mobile' => [
                        'The mobile number has already been taken.',
                    ],
                ]
            );
        }

        if (
            !empty($data['email'])
            && $this->userService->emailExists($data['email'])
        ) {
            JsonResponse::error(
                message: 'This email address is already registered.',
                statusCode: 422,
                errors: [
                    'email' => [
                        'The email address has already been taken.',
                    ],
                ]
            );
        }

        $user = $this->userService->create($data);

        JsonResponse::success(
            data: $user,
            message: 'User created successfully.',
            statusCode: 201
        );
    }
}
