<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database\DatabaseManager;
use App\Core\Database\MigrationManager;
use App\Core\Modules\ModuleManager;

$app = require __DIR__ . '/../bootstrap/app.php';

$moduleManager = $app->make(ModuleManager::class);
$paths = $moduleManager->migrationPaths();

if (!isset($paths['User'])) {
    throw new RuntimeException('User module migration path not found.');
}

$migrationsPath = $paths['User'];

if (!is_dir($migrationsPath)) {
    throw new RuntimeException('User migrations directory does not exist.');
}

$testFile = $migrationsPath . '/9999_12_31_000001_create_migration_test_table.php';

if (file_exists($testFile)) {
    throw new RuntimeException('Test migration file already exists.');
}

$migrationCode = <<<'PHP'
<?php

declare(strict_types=1);

use App\Core\Database\Migration;

return new class implements Migration {
    public function up(PDO $connection): void
    {
        $connection->exec(
            'CREATE TABLE migration_test_table (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(100) NOT NULL
            )'
        );
    }

    public function down(PDO $connection): void
    {
        $connection->exec(
            'DROP TABLE IF EXISTS migration_test_table'
        );
    }
};
PHP;

if (file_put_contents($testFile, $migrationCode) === false) {
    throw new RuntimeException('Could not create test migration.');
}

try {
    $database = new DatabaseManager([
        'default' => 'sqlite',
        'connections' => [
            'sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
            ],
        ],
    ]);

    $manager = new MigrationManager(
        $database,
        $moduleManager
    );

    $connection = $database->connection();

    echo "Starting migration lifecycle tests...\n\n";

    $executed = $manager->migrate();

    if (count($executed) !== 1) {
        throw new RuntimeException('Migration was not executed exactly once.');
    }

    echo "[OK] Migration executed.\n";

    $table = $connection->query(
        "SELECT name FROM sqlite_master
         WHERE type = 'table'
         AND name = 'migration_test_table'"
    )->fetchColumn();

    if ($table !== 'migration_test_table') {
        throw new RuntimeException('Test table was not created.');
    }

    echo "[OK] Test table created.\n";

    $secondRun = $manager->migrate();

    if ($secondRun !== []) {
        throw new RuntimeException('Migration ran more than once.');
    }

    echo "[OK] Duplicate execution prevented.\n";

    $rolledBack = $manager->rollback();

    if (count($rolledBack) !== 1) {
        throw new RuntimeException('Migration rollback failed.');
    }

    echo "[OK] Migration rolled back.\n";

    $table = $connection->query(
        "SELECT name FROM sqlite_master
         WHERE type = 'table'
         AND name = 'migration_test_table'"
    )->fetchColumn();

    if ($table !== false) {
        throw new RuntimeException('Test table still exists after rollback.');
    }

    echo "[OK] Test table removed.\n";

    $emptyRollback = $manager->rollback();

    if ($emptyRollback !== []) {
        throw new RuntimeException('Empty rollback should return an empty array.');
    }

    echo "[OK] Empty rollback handled.\n";

    echo "\nAll migration lifecycle tests passed successfully.\n";
} finally {
    if (file_exists($testFile)) {
        unlink($testFile);
    }
}
