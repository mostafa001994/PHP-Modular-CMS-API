<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database\MigrationManager;

$app = require __DIR__ . '/../bootstrap/app.php';

$manager = $app->make(MigrationManager::class);

try {
    $executed = $manager->migrate();

    echo "Executed migrations:\n";

    foreach ($executed as $migration) {
        echo "- {$migration}\n";
    }

    echo count($executed) === 0
        ? "Nothing to migrate.\n"
        : "Migrations completed successfully.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);

    exit(1);
}
