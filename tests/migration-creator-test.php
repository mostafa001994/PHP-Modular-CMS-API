<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database\MigrationCreator;

$creator = new MigrationCreator();

echo "Starting migration creator tests...\n\n";

$filePath = null;

try {
    // Test 1: Create migration
    $filePath = $creator->create(
        'User',
        'create_migration_generator_test_table'
    );

    if (!is_file($filePath)) {
        throw new RuntimeException('Migration file was not created.');
    }

    echo "[OK] Migration file created.\n";

    // Test 2: Check generated filename
    $fileName = basename($filePath);

    if (
        preg_match(
            '/^\d{4}_\d{2}_\d{2}_\d{6}_create_migration_generator_test_table\.php$/',
            $fileName
        ) !== 1
    ) {
        throw new RuntimeException('Generated filename is invalid.');
    }

    echo "[OK] Migration filename is valid.\n";

    // Test 3: Check generated content
    $content = file_get_contents($filePath);

    if (
        !is_string($content)
        || !str_contains($content, 'implements Migration')
        || !str_contains($content, 'function up(')
        || !str_contains($content, 'function down(')
    ) {
        throw new RuntimeException('Generated migration content is invalid.');
    }

    echo "[OK] Migration content is valid.\n";

    // Test 4: Check duplicate module
    try {
        $creator->create(
            'UnknownModule',
            'create_test_table'
        );

        throw new RuntimeException(
            'Unknown module should not be accepted.'
        );
    } catch (RuntimeException $exception) {
        if (
            $exception->getMessage()
            === 'Unknown module should not be accepted.'
        ) {
            throw $exception;
        }
    }

    echo "[OK] Unknown module rejected.\n";

    // Test 5: Check invalid migration name
    try {
        $creator->create(
            'User',
            '../invalid_migration'
        );

        throw new RuntimeException(
            'Invalid migration name should not be accepted.'
        );
    } catch (RuntimeException $exception) {
        if (
            $exception->getMessage()
            === 'Invalid migration name should not be accepted.'
        ) {
            throw $exception;
        }
    }

    echo "[OK] Invalid migration name rejected.\n";

    echo "\nAll migration creator tests passed successfully.\n";
} finally {
    if ($filePath !== null && is_file($filePath)) {
        unlink($filePath);
    }
}
