<?php

declare(strict_types=1);

namespace App\Modules\User\Controllers;

use App\Core\Http\Controllers\BaseController;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;

class UserController extends BaseController
{
    public function index(Request $request): never
    {
        JsonResponse::success(
            data: [],
            message: 'Users retrieved successfully.'
        );
    }

    public function show(
        Request $request,
        array $parameters
    ): never {
        JsonResponse::success(
            data: [
                'id' => $parameters['id'],
            ],
            message: 'User retrieved successfully.'
        );
    }
}
