<?php

declare(strict_types=1);

namespace App\Modules\User\Requests;

use App\Core\Http\Requests\FormRequest;
use App\Modules\User\DTOs\CreateUserDTO;

final class StoreUserRequest extends FormRequest
{
    protected function rules(): array
    {
        return [
            'mobile' => 'required|min:10|max:20',
            'full_name' => 'min:3|max:150',
            'email' => 'email|max:190',
            'password' => 'min:8|max:255',
        ];
    }

    public function toDTO(): CreateUserDTO
    {
        return CreateUserDTO::fromArray(
            $this->validated()
        );
    }
}
