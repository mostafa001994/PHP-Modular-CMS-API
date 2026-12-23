<?php

declare(strict_types=1);

namespace App\Modules\Auth\Requests;

use App\Core\Http\Requests\FormRequest;

final class RequestOtpRequest extends FormRequest
{
    protected function rules(): array
    {
        return [
            'mobile' => 'required|min:10|max:20',
        ];
    }
}
