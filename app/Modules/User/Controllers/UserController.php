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
        JsonResponse::send([
            'success' => true,
            'message' => 'Users retrieved successfully.',
            'data' => [],
        ]);
    }

    public function show(
        Request $request,
        array $parameters
    ): never {
        JsonResponse::send([
            'success' => true,
            'message' => 'User retrieved successfully.',
            'data' => [
                'id' => $parameters['id'],
            ],
        ]);
    }
}
