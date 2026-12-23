<?php

declare(strict_types=1);

namespace App\Modules\Auth\Contracts;

interface SmsSenderInterface
{
    public function send(
        string $mobile,
        string $message
    ): void;
}
