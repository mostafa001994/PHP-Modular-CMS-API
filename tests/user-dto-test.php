<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Modules\User\DTOs\CreateUserDTO;
use App\Modules\User\DTOs\UpdateUserDTO;
use App\Modules\User\DTOs\UserFilterDTO;

$createDTO = CreateUserDTO::fromArray([
    'mobile' => '09123456789',
    'full_name' => 'Test User',
    'email' => 'test@example.com',
]);

assert($createDTO->mobile === '09123456789');
assert($createDTO->full_name === 'Test User');
assert($createDTO->password === null);

$updateDTO = UpdateUserDTO::fromArray([
    'full_name' => 'Updated User',
]);

assert($updateDTO->toArray() === [
    'full_name' => 'Updated User',
]);

$updateDTO = UpdateUserDTO::fromArray([
    'email' => null,
]);

assert($updateDTO->toArray() === [
    'email' => null,
]);

$emptyUpdateDTO = UpdateUserDTO::fromArray([]);

assert($emptyUpdateDTO->toArray() === []);

$filterDTO = UserFilterDTO::fromArray([
    'page' => 2,
    'per_page' => 20,
]);

assert($filterDTO->page === 2);
assert($filterDTO->per_page === 20);

$defaultFilterDTO = UserFilterDTO::fromArray([]);

assert($defaultFilterDTO->page === 1);
assert($defaultFilterDTO->per_page === 10);

$invalidFilterException = false;

try {
    UserFilterDTO::fromArray([
        'page' => 0,
    ]);
} catch (InvalidArgumentException) {
    $invalidFilterException = true;
}

assert($invalidFilterException);

$unknownFieldException = false;

try {
    CreateUserDTO::fromArray([
        'mobile' => '09123456789',
        'is_admin' => true,
    ]);
} catch (InvalidArgumentException) {
    $unknownFieldException = true;
}

assert($unknownFieldException);

echo "All User DTO tests passed successfully." . PHP_EOL;
