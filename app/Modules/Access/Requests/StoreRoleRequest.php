<?php

declare(strict_types=1);

namespace App\Modules\Access\Requests;

use App\Core\Http\Requests\FormRequest;

final class StoreRoleRequest extends FormRequest
{
    protected function rules(): array
    {
        return [
            'name' => 'required|min:2|max:100',
            'slug' => 'required|min:2|max:100',
            'description' => 'nullable|max:255',
        ];
    }
}
