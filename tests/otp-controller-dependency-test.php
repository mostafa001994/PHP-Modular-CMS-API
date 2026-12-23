<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Application;
use App\Modules\Auth\Contracts\SmsSenderInterface;
use App\Modules\Auth\Providers\AuthServiceProvider;
use App\Modules\Auth\Services\FakeSmsSender;

$app = new Application([]);

$provider = new AuthServiceProvider();

$provider->register($app);

$smsSender = $app->make(SmsSenderInterface::class);

if (!$smsSender instanceof FakeSmsSender) {
    throw new RuntimeException(
        'FakeSmsSender was not resolved correctly.'
    );
}

$smsSender->send(
    '09123456789',
    'Your verification code is: 123456'
);

$message = $smsSender->lastMessage();

if ($message === null) {
    throw new RuntimeException(
        'SMS message was not stored.'
    );
}

if ($message['mobile'] !== '09123456789') {
    throw new RuntimeException(
        'SMS mobile number is incorrect.'
    );
}

if ($message['message'] !== 'Your verification code is: 123456') {
    throw new RuntimeException(
        'SMS message content is incorrect.'
    );
}

echo "OTP controller dependency test passed.\n";