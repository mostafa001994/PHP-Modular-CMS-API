<?php

declare(strict_types=1);

namespace App\Modules\User\Requests;

use App\Core\Http\Requests\FormRequest;
use App\Modules\User\DTOs\UpdateUserDTO;

final class UpdateUserRequest extends FormRequest
{
    protected function rules(): array
    {
        return [
            'mobile' => 'min:10|max:20',
            'full_name' => 'min:3|max:150',
            'email' => 'email|max:190',
            'password' => 'min:8|max:255',
            'birth_date' => 'date',
            'gender' => 'in:male,female,other,prefer_not_to_say',
            'avatar_path' => 'max:255',
            'status' => 'in:active,inactive,blocked',
        ];
    }

    public function toDTO(): UpdateUserDTO
    {
        return UpdateUserDTO::fromArray(
            $this->validated()
        );
    }
}
