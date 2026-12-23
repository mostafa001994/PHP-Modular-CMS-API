<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database\DatabaseManager;
use App\Modules\Auth\Repositories\OtpVerificationRepository;
use DateTimeImmutable;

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

$now = new DateTimeImmutable();
$expiresAt = $now->modify('+2 minutes');

$firstId = $repository->create(
    '09123456789',
    'first_hash',
    $expiresAt,
    '127.0.0.1',
    'Test Browser'
);

assert($firstId > 0);

$secondId = $repository->create(
    '09123456789',
    'second_hash',
    $expiresAt,
    '127.0.0.1',
    'Test Browser'
);

assert($secondId > $firstId);

$latest = $repository->findLatestByMobile('09123456789');

assert($latest !== null);
assert((int) $latest['id'] === $secondId);
assert($latest['code_hash'] === 'second_hash');

$repository->incrementAttempts($secondId);

$statement = $connection->prepare(
    'SELECT attempts FROM otp_verifications WHERE id = :id'
);

$statement->execute([
    'id' => $secondId,
]);

assert((int) $statement->fetchColumn() === 1);

$repository->markAsVerified($secondId);

$statement = $connection->prepare(
    'SELECT verified_at FROM otp_verifications WHERE id = :id'
);

$statement->execute([
    'id' => $secondId,
]);

assert($statement->fetchColumn() !== false);

$since = $now->modify('-1 minute');

assert(
    $repository->countByMobileSince(
        '09123456789',
        $since
    ) === 2
);

assert(
    $repository->countByIpSince(
        '127.0.0.1',
        $since
    ) === 2
);

assert(
    $repository->findLatestByMobile('09999999999') === null
);

echo "OTP verification repository tests passed successfully.\n";
