<?php

declare(strict_types=1);

namespace App\Modules\Access\Requests;

use App\Core\Http\Requests\FormRequest;

final class UpdatePermissionRequest extends FormRequest
{
    protected function rules(): array
    {
        return [
            'name' => 'min:2|max:100',
            'slug' => 'min:2|max:100',
            'description' => 'max:255',
        ];
    }
}
