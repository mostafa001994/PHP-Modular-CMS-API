<?php

declare(strict_types=1);

use App\Core\Database\DatabaseManager;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$app = require dirname(__DIR__) . '/bootstrap/app.php';

// Test 1: Resolve DatabaseManager from the container.
$database = $app->make(DatabaseManager::class);

if (!$database instanceof DatabaseManager) {
    throw new RuntimeException(
        'DatabaseManager could not be resolved.'
    );
}

echo "DatabaseManager resolution: OK\n";

// Test 2: Database connection must be lazy.
if ($database->getConnections() !== []) {
    throw new RuntimeException(
        'Database connection should not be created during bootstrap.'
    );
}

echo "Lazy connection: OK\n";

// Test 3: Verify SQLite connection if the driver is available.
if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    $sqlite = new DatabaseManager([
        'default' => 'sqlite',
        'connections' => [
            'sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
            ],
        ],
    ]);

    $connection = $sqlite->connection();

    if (!$connection instanceof PDO) {
        throw new RuntimeException(
            'SQLite connection failed.'
        );
    }

    $result = $connection->query('SELECT 1')->fetchColumn();

    if ((int) $result !== 1) {
        throw new RuntimeException(
            'SQLite query test failed.'
        );
    }

    echo "SQLite connection and query: OK\n";

    // Test 4: Connection caching.
    $secondConnection = $sqlite->connection();

    if ($connection !== $secondConnection) {
        throw new RuntimeException(
            'Database connection was not cached.'
        );
    }

    echo "Connection caching: OK\n";

    // Test 5: Disconnect.
    $sqlite->disconnect();

    if ($sqlite->getConnections() !== []) {
        throw new RuntimeException(
            'Database disconnect failed.'
        );
    }

    echo "Disconnect: OK\n";
} else {
    echo "SQLite tests skipped: pdo_sqlite is not installed.\n";
}

echo "\nAll available database tests passed.\n";