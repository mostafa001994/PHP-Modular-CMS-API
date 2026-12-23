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

$sms = $app->make(SmsSenderInterface::class);

if (!$sms instanceof FakeSmsSender) {
    throw new RuntimeException('Incorrect SMS sender implementation.');
}

$sms->send('09120000000', 'Your verification code is 123456.');

if (count($sms->messages()) !== 1) {
    throw new RuntimeException('SMS message was not stored.');
}

if ($sms->lastMessage()['mobile'] !== '09120000000') {
    throw new RuntimeException('Incorrect recipient mobile.');
}

if ($sms->lastMessage()['message'] !== 'Your verification code is 123456.') {
    throw new RuntimeException('Incorrect SMS message.');
}

$secondInstance = $app->make(SmsSenderInterface::class);

if ($sms !== $secondInstance) {
    throw new RuntimeException('SMS sender must be a singleton.');
}

$sms->clear();

if ($sms->messages() !== []) {
    throw new RuntimeException('SMS messages were not cleared.');
}

echo "Fake SMS sender tests passed successfully." . PHP_EOL;
