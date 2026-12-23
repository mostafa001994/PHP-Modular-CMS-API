<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database\DatabaseManager;
use App\Modules\Auth\Repositories\OtpVerificationRepository;
use App\Modules\Auth\Services\FakeSmsSender;
use App\Modules\Auth\Services\OtpService;

$config = [
    'default' => 'sqlite',
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ],
    ],
];

$database = new DatabaseManager($config);
$connection = $database->connection();

$connection->exec("
    CREATE TABLE otp_verifications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        mobile VARCHAR(20) NOT NULL,
        code_hash VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        verified_at DATETIME NULL,
        attempts INTEGER NOT NULL DEFAULT 0,
        ip VARCHAR(45) NULL,
        user_agent VARCHAR(500) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )
");

$repository = new OtpVerificationRepository($database);
$smsSender = new FakeSmsSender();
$service = new OtpService($repository, $smsSender);

$assertThrows = function (callable $callback, string $message): void {
    try {
        $callback();
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException($message);
};

$getCode = function (string $mobile) use ($smsSender): string {
    $message = $smsSender->lastMessage();

    if ($message === null) {
        throw new RuntimeException('OTP SMS was not sent.');
    }

    if ($message['mobile'] !== $mobile) {
        throw new RuntimeException('Incorrect OTP recipient.');
    }

    if (
        preg_match(
            '/Your verification code is: ([0-9]{6})$/',
            $message['message'],
            $matches
        ) !== 1
    ) {
        throw new RuntimeException('Invalid OTP SMS content.');
    }

    return $matches[1];
};

// Test successful OTP generation and SMS delivery.
$service->requestCode('09120000001');
$code = $getCode('09120000001');

if (strlen($code) !== 6) {
    throw new RuntimeException('OTP must contain six digits.');
}

// Test successful OTP verification.
if ($service->verifyCode('09120000001', $code) !== true) {
    throw new RuntimeException('OTP verification failed.');
}

// Test that a verified OTP cannot be used again.
$assertThrows(
    fn () => $service->verifyCode('09120000001', $code),
    'A verified OTP must not be accepted again.'
);

// Test invalid OTP attempts.
$service->requestCode('09120000002');
$validCode = $getCode('09120000002');

for ($attempt = 0; $attempt < 5; $attempt++) {
    $assertThrows(
        fn () => $service->verifyCode('09120000002', '000000'),
        'An invalid OTP must be rejected.'
    );
}

$assertThrows(
    fn () => $service->verifyCode('09120000002', $validCode),
    'OTP verification must stop after five failed attempts.'
);

// Test expired OTP.
$service->requestCode('09120000003');
$expiredCode = $getCode('09120000003');

$connection->exec("
    UPDATE otp_verifications
    SET expires_at = '2000-01-01 00:00:00'
    WHERE mobile = '09120000003'
");

$assertThrows(
    fn () => $service->verifyCode('09120000003', $expiredCode),
    'An expired OTP must not be accepted.'
);

// Test resend cooldown.
$service->requestCode('09120000004');

$assertThrows(
    fn () => $service->requestCode('09120000004'),
    'OTP must not be requested again during the cooldown.'
);

// Test hourly request limit.
for ($i = 0; $i < 5; $i++) {
    $service->requestCode('09120000005');

    $connection->exec("
        UPDATE otp_verifications
        SET created_at = datetime('now', '-61 seconds')
        WHERE id = (
            SELECT MAX(id)
            FROM otp_verifications
            WHERE mobile = '09120000005'
        )
    ");
}

$assertThrows(
    fn () => $service->requestCode('09120000005'),
    'The hourly OTP request limit must be enforced.'
);

// Test SMS sender stores all sent messages.
if (count($smsSender->messages()) !== 9) {
    throw new RuntimeException('Unexpected number of SMS messages.');
}

echo "OTP service tests passed successfully." . PHP_EOL;
