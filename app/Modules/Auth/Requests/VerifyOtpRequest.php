<?php

declare(strict_types=1);

namespace App\Modules\Auth\Requests;

use App\Core\Http\Requests\FormRequest;

final class VerifyOtpRequest extends FormRequest
{
    protected function rules(): array
    {
        return [
            'mobile' => 'required|min:10|max:20',
            'code' => 'required|min:6|max:6',
        ];
    }
}
