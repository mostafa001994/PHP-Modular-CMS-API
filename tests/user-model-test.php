<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database\DatabaseManager;
use App\Modules\User\Models\User;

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
    CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        mobile VARCHAR(20) NOT NULL UNIQUE,
        full_name VARCHAR(150) NULL,
        password_hash VARCHAR(255) NULL,
        email VARCHAR(190) NULL UNIQUE,
        birth_date DATE NULL,
        gender VARCHAR(30) NULL,
        avatar_path VARCHAR(255) NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'active',
        is_admin INTEGER NOT NULL DEFAULT 0,
        mobile_verified_at DATETIME NULL,
        last_login_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL
    )
");

$userModel = new User($database);

// Create user
$user = $userModel->create([
    'mobile' => '09120000000',
    'full_name' => 'Test User',
    'email' => 'test@example.com',
    'password' => '12345678',
]);

assert($user->getId() !== null);
assert($user->getAttribute('mobile') === '09120000000');
assert($user->getPasswordHash() !== null);
assert(password_verify('12345678', $user->getPasswordHash()));

// Password must not appear in JSON output.
assert(!array_key_exists('password_hash', $user->toArray()));

// Find by mobile
$foundUser = $userModel->findByMobile('09120000000');

assert($foundUser !== null);
assert($foundUser->getId() === $user->getId());

// Find by email
$foundByEmail = $userModel->findByEmail('test@example.com');

assert($foundByEmail !== null);

// Update user
$foundUser->update([
    'full_name' => 'Updated User',
]);

assert($foundUser->getAttribute('full_name') === 'Updated User');

// Get all users
$users = $userModel->all();

assert(count($users) === 1);

// Delete user
assert($foundUser->delete() === true);

assert($userModel->find($user->getId()) === null);

echo "All User model tests passed successfully." . PHP_EOL;
