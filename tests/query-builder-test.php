<?php

declare(strict_types=1);

use App\Core\Database\DatabaseManager;

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    echo "QueryBuilder tests skipped: pdo_sqlite is not installed.\n";
    exit(0);
}

$database = new DatabaseManager([
    'default' => 'sqlite',
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ],
    ],
]);

$pdo = $database->connection();

$pdo->exec("
    CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL,
        age INTEGER NOT NULL
    )
");

$query = $database->table('users');

// Test 1: Insert
$firstId = $query->insert([
    'name' => 'Ali',
    'email' => 'ali@example.com',
    'age' => 25,
]);

if ((int) $firstId !== 1) {
    throw new RuntimeException('Insert test failed.');
}

echo "Insert: OK\n";

// Test 2: Insert another record
$query->insert([
    'name' => 'Sara',
    'email' => 'sara@example.com',
    'age' => 30,
]);

echo "Multiple inserts: OK\n";

// Test 3: Get
$users = $database
    ->table('users')
    ->get();

if (count($users) !== 2) {
    throw new RuntimeException('Get test failed.');
}

echo "Get: OK\n";

// Test 4: Where
$user = $database
    ->table('users')
    ->where('name', 'Ali')
    ->first();

if ($user === null || $user['email'] !== 'ali@example.com') {
    throw new RuntimeException('Where test failed.');
}

echo "Where: OK\n";

// Test 5: Find
$user = $database
    ->table('users')
    ->find(2);

if ($user === null || $user['name'] !== 'Sara') {
    throw new RuntimeException('Find test failed.');
}

echo "Find: OK\n";

// Test 6: OrderBy and Limit
$users = $database
    ->table('users')
    ->orderBy('age', 'DESC')
    ->limit(1)
    ->get();

if (count($users) !== 1 || $users[0]['name'] !== 'Sara') {
    throw new RuntimeException('OrderBy or Limit test failed.');
}

echo "OrderBy and Limit: OK\n";

// Test 7: Offset
$users = $database
    ->table('users')
    ->orderBy('id')
    ->offset(1)
    ->limit(1)
    ->get();

if (count($users) !== 1 || $users[0]['name'] !== 'Sara') {
    throw new RuntimeException('Offset test failed.');
}

echo "Offset: OK\n";

// Test 8: Count
$count = $database
    ->table('users')
    ->where('age', '>=', 25)
    ->count();

if ($count !== 2) {
    throw new RuntimeException('Count test failed.');
}

echo "Count: OK\n";

// Test 9: Update
$updated = $database
    ->table('users')
    ->where('id', 1)
    ->update([
        'age' => 26,
    ]);

if ($updated !== 1) {
    throw new RuntimeException('Update test failed.');
}

$user = $database
    ->table('users')
    ->find(1);

if ((int) $user['age'] !== 26) {
    throw new RuntimeException('Update verification failed.');
}

echo "Update: OK\n";

// Test 10: OR Where
$users = $database
    ->table('users')
    ->where('name', 'Ali')
    ->orWhere('name', 'Sara')
    ->get();

if (count($users) !== 2) {
    throw new RuntimeException('OrWhere test failed.');
}

echo "OrWhere: OK\n";

// Test 11: Delete
$deleted = $database
    ->table('users')
    ->where('id', 2)
    ->delete();

if ($deleted !== 1) {
    throw new RuntimeException('Delete test failed.');
}

echo "Delete: OK\n";

// Test 12: SQL identifier validation
try {
    $database->table('users; DROP TABLE users');

    throw new RuntimeException(
        'Identifier validation test failed.'
    );
} catch (InvalidArgumentException $exception) {
    echo "Identifier validation: OK\n";
}

// Test 13: Prevent update without where
try {
    $database->table('users')->update([
        'name' => 'Changed',
    ]);

    throw new RuntimeException(
        'Update safety test failed.'
    );
} catch (RuntimeException $exception) {
    if ($exception->getMessage() === 'Update safety test failed.') {
        throw $exception;
    }

    echo "Update safety: OK\n";
}

// Test 14: Prevent delete without where
try {
    $database->table('users')->delete();

    throw new RuntimeException(
        'Delete safety test failed.'
    );
} catch (RuntimeException $exception) {
    if ($exception->getMessage() === 'Delete safety test failed.') {
        throw $exception;
    }

    echo "Delete safety: OK\n";
}

echo "\nAll QueryBuilder tests passed.\n";