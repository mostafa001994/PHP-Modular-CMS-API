<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\DTO\DataTransferObject;
use App\Core\DTO\DTOFactory;

final class TestUserDTO extends DataTransferObject
{
    public function __construct(
        public readonly string $mobile,
        public readonly ?string $full_name = null,
        public readonly ?string $email = null
    ) {
    }
}

$dto = TestUserDTO::fromArray([
    'mobile' => '09123456789',
    'full_name' => 'Test User',
    'email' => 'test@example.com',
]);

assert($dto instanceof TestUserDTO);
assert($dto->mobile === '09123456789');
assert($dto->full_name === 'Test User');
assert($dto->email === 'test@example.com');

assert($dto->toArray() === [
    'mobile' => '09123456789',
    'full_name' => 'Test User',
    'email' => 'test@example.com',
]);

$json = json_encode($dto);

assert(is_string($json));
assert(str_contains($json, '09123456789'));

$defaultDto = TestUserDTO::fromArray([
    'mobile' => '09111111111',
]);

assert($defaultDto->full_name === null);
assert($defaultDto->email === null);

$unknownFieldException = false;

try {
    DTOFactory::create(TestUserDTO::class, [
        'mobile' => '09123456789',
        'unknown_field' => 'value',
    ]);
} catch (InvalidArgumentException) {
    $unknownFieldException = true;
}

assert($unknownFieldException);

$missingFieldException = false;

try {
    TestUserDTO::fromArray([]);
} catch (InvalidArgumentException) {
    $missingFieldException = true;
}

assert($missingFieldException);

$invalidTypeException = false;

try {
    TestUserDTO::fromArray([
        'mobile' => 123456789,
    ]);
} catch (InvalidArgumentException) {
    $invalidTypeException = true;
}

assert($invalidTypeException);

echo "All DTO tests passed successfully." . PHP_EOL;
