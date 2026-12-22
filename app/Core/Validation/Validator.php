<?php

declare(strict_types=1);

namespace App\Core\Validation;

class Validator
{
    private array $errors = [];

    private function __construct(
        private readonly array $data,
        private readonly array $rules,
        private readonly array $messages = []
    ) {
    }

    public static function make(
        array $data,
        array $rules,
        array $messages = []
    ): self {
        $validator = new self($data, $rules, $messages);
        $validator->validate();

        return $validator;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validate(): array
    {
        foreach ($this->rules as $field => $fieldRules) {
            $fieldRules = is_array($fieldRules)
                ? $fieldRules
                : explode('|', $fieldRules);

            foreach ($fieldRules as $rule) {
                [$ruleName, $parameter] = array_pad(
                    explode(':', $rule, 2),
                    2,
                    null
                );

                $value = $this->data[$field] ?? null;

                if ($ruleName === 'required') {
                    $this->checkRequired($field, $value);
                    continue;
                }

                // سایر Ruleها برای مقدار خالی اجرا نمی‌شوند.
                if ($value === null || $value === '') {
                    continue;
                }

                switch ($ruleName) {
                    case 'email':
                        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $this->addError($field, $ruleName);
                        }
                        break;

                    case 'min':
                        if ($this->getLength($value) < (int) $parameter) {
                            $this->addError($field, $ruleName, $parameter);
                        }
                        break;

                    case 'max':
                        if ($this->getLength($value) > (int) $parameter) {
                            $this->addError($field, $ruleName, $parameter);
                        }
                        break;
                }
            }
        }

        return $this->errors;
    }

    public function validated(): array
    {
        if ($this->fails()) {
            throw new ValidationException($this->errors);
        }

        return array_intersect_key(
            $this->data,
            $this->rules
        );
    }

    private function checkRequired(string $field, mixed $value): void
    {
        if (
            $value === null ||
            $value === '' ||
            (is_array($value) && $value === [])
        ) {
            $this->addError($field, 'required');
        }
    }

    private function getLength(mixed $value): int
    {
        if (is_array($value)) {
            return count($value);
        }

        if (is_string($value)) {
            return mb_strlen($value);
        }

        return is_numeric($value) ? strlen((string) $value) : 0;
    }

    private function addError(
        string $field,
        string $rule,
        mixed $parameter = null
    ): void {
        $key = "{$field}.{$rule}";

        $message = $this->messages[$key] ?? match ($rule) {
            'required' => "The {$field} field is required.",
            'email' => "The {$field} must be a valid email address.",
            'min' => "The {$field} must be at least {$parameter} characters.",
            'max' => "The {$field} may not be greater than {$parameter} characters.",
            default => "The {$field} field is invalid.",
        };

        $this->errors[$field][] = $message;
    }
}
