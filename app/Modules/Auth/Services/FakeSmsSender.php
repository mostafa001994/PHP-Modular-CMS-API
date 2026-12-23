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

        $sms = [
            'mobile' => $mobile,
            'message' => $message,
            'sent_at' => date('Y-m-d H:i:s'),
        ];

        $projectRoot = dirname(__DIR__, 4);
        $logDirectory = $projectRoot . '/storage/logs';
        $logFile = $logDirectory . '/otp.log';

        if (
            !is_dir($logDirectory)
            && !mkdir($logDirectory, 0775, true)
            && !is_dir($logDirectory)
        ) {
            throw new RuntimeException(
                'Could not create SMS log directory.'
            );
        }

        $logEntry = json_encode(
            $sms,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($logEntry === false) {
            throw new RuntimeException(
                'Could not encode SMS log entry.'
            );
        }

        $written = file_put_contents(
            $logFile,
            $logEntry . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        if ($written === false) {
            throw new RuntimeException(
                'Could not write SMS log file.'
            );
        }

        $this->messages[] = $sms;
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
