<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database\DatabaseManager;
use App\Modules\User\Models\User;
use App\Modules\User\Services\UserService;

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
$userService = new UserService($userModel);

// Create user
$user = $userService->create([
    'mobile' => '09120000001',
    'full_name' => 'Service Test User',
    'email' => 'service@example.com',
    'password' => '12345678',
]);

assert($user->getId() !== null);

// Find by ID
$foundUser = $userService->findById($user->getId());

assert($foundUser !== null);
assert($foundUser->getAttribute('full_name') === 'Service Test User');

// Find by mobile
assert(
    $userService->findByMobile('09120000001') !== null
);

// Find by email
assert(
    $userService->findByEmail('service@example.com') !== null
);

// Check existence
assert($userService->mobileExists('09120000001'));
assert($userService->emailExists('service@example.com'));

// Update
$updatedUser = $userService->update(
    $user->getId(),
    [
        'full_name' => 'Updated Service User',
    ]
);

assert(
    $updatedUser->getAttribute('full_name')
    === 'Updated Service User'
);

// Get all
$users = $userService->getAll();

assert(count($users) === 1);

// Delete
assert($userService->delete($user->getId()) === true);

assert($userService->findById($user->getId()) === null);

echo "All UserService tests passed successfully." . PHP_EOL;
