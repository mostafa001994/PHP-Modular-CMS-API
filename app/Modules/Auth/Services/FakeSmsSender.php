<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Contracts\SmsSenderInterface;
use RuntimeException;

final class FakeSmsSender implements SmsSenderInterface
{
    private array $messages = [];

    public function send(
        string $mobile,
        string $message
    ): void {
        if (trim($mobile) === '') {
            throw new RuntimeException('Mobile number is required.');
        }

        if (trim($message) === '') {
            throw new RuntimeException('SMS message cannot be empty.');
        }

        $this->messages[] = [
            'mobile' => $mobile,
            'message' => $message,
        ];
    }

    public function messages(): array
    {
        return $this->messages;
    }

    public function lastMessage(): ?array
    {
        if ($this->messages === []) {
            return null;
        }

        return $this->messages[array_key_last($this->messages)];
    }

    public function clear(): void
    {
        $this->messages = [];
    }
}
