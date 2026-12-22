<?php

declare(strict_types=1);

namespace App\Core\Http\Requests;

use App\Core\Http\Request;
use App\Core\Validation\Validator;

abstract class FormRequest
{
    private array $validatedData;

    public function __construct(Request $request)
    {
        $validator = Validator::make(
            $request->input(),
            $this->rules()
        );

        $this->validatedData = $validator->validated();
    }

    abstract protected function rules(): array;

    public function validated(): array
    {
        return $this->validatedData;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->validatedData);
    }

    public function input(
        string $key,
        mixed $default = null
    ): mixed {
        return $this->validatedData[$key] ?? $default;
    }
}
