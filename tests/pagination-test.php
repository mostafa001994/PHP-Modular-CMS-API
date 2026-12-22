<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database\QueryBuilder;

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$pdo->exec('
    CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name VARCHAR(100) NOT NULL
    )
');

$insert = $pdo->prepare('INSERT INTO users (name) VALUES (?)');

for ($i = 1; $i <= 25; $i++) {
    $insert->execute(["User {$i}"]);
}

$builder = new QueryBuilder($pdo, 'users');

$result = $builder
    ->orderBy('id')
    ->paginate(10, 1);

assert(count($result['data']) === 10);
assert($result['current_page'] === 1);
assert($result['per_page'] === 10);
assert($result['total'] === 25);
assert($result['last_page'] === 3);
assert($result['data'][0]['name'] === 'User 1');

$result = $builder
    ->paginate(10, 2);

assert(count($result['data']) === 10);
assert($result['current_page'] === 2);
assert($result['data'][0]['name'] === 'User 11');

$result = $builder
    ->paginate(10, 3);

assert(count($result['data']) === 5);
assert($result['current_page'] === 3);
assert($result['data'][0]['name'] === 'User 21');

$result = $builder
    ->paginate(10, 100);

assert($result['current_page'] === 3);
assert(count($result['data']) === 5);

$result = (new QueryBuilder($pdo, 'users'))
    ->where('id', '>', 10)
    ->paginate(5, 1);

assert($result['total'] === 15);
assert(count($result['data']) === 5);

$invalidPageException = false;

try {
    (new QueryBuilder($pdo, 'users'))->paginate(10, 0);
} catch (InvalidArgumentException) {
    $invalidPageException = true;
}

assert($invalidPageException);

$invalidPerPageException = false;

try {
    (new QueryBuilder($pdo, 'users'))->paginate(0, 1);
} catch (InvalidArgumentException) {
    $invalidPerPageException = true;
}

assert($invalidPerPageException);

echo "All Pagination tests passed successfully." . PHP_EOL;
