<?php

declare(strict_types=1);

namespace App\Modules\Access\Requests;

use App\Core\Http\Requests\FormRequest;

final class UpdateRoleRequest extends FormRequest
{
    protected function rules(): array
    {
        return [
            'name' => 'nullable|min:2|max:100',
            'slug' => 'nullable|min:2|max:100',
            'description' => 'nullable|max:255',
        ];
    }
}
