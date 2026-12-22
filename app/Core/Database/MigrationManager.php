<?php

declare(strict_types=1);

namespace App\Core\Database;

use PDO;
use RuntimeException;
use Throwable;

class MigrationManager
{
    private const TABLE = 'migrations';

    public function __construct(
        private readonly DatabaseManager $database,
        private readonly \App\Core\Modules\ModuleManager $modules
    ) {
    }

    public function migrate(): array
    {
        $connection = $this->database->connection();

        $this->createRepository($connection);

        $files = $this->migrationFiles();
        $executed = $this->executedMigrations($connection);

        $pending = [];

        foreach ($files as $name => $file) {
            if (isset($executed[$name])) {
                continue;
            }

            $pending[$name] = $file;
        }

        if ($pending === []) {
            return [];
        }

        $batch = $this->nextBatch($connection);
        $results = [];

        $useTransaction = $this->supportsTransactionalDdl($connection);

        foreach ($pending as $name => $file) {
            $migration = $this->resolveMigration($file);

            if ($useTransaction) {
                $connection->beginTransaction();
            }

            try {
                $migration->up($connection);

                $statement = $connection->prepare(
                    'INSERT INTO ' . self::TABLE . ' (migration, batch)
                     VALUES (:migration, :batch)'
                );

                $statement->execute([
                    'migration' => $name,
                    'batch' => $batch,
                ]);

                if ($useTransaction && $connection->inTransaction()) {
                    $connection->commit();
                }

                $results[] = $name;
            } catch (Throwable $exception) {
                if ($connection->inTransaction()) {
                    $connection->rollBack();
                }

                throw $exception;
            }
        }

        return $results;
    }

    public function rollback(): array
    {
        $connection = $this->database->connection();

        $this->createRepository($connection);

        $statement = $connection->query(
            'SELECT migration FROM ' . self::TABLE .
            ' WHERE batch = (SELECT MAX(batch) FROM ' . self::TABLE . ')' .
            ' ORDER BY id DESC'
        );

        $migrations = $statement->fetchAll(PDO::FETCH_COLUMN);

        if ($migrations === []) {
            return [];
        }

        $files = $this->migrationFiles();
        $rolledBack = [];

        $useTransaction = $this->supportsTransactionalDdl($connection);

        foreach ($migrations as $name) {
            if (!isset($files[$name])) {
                throw new RuntimeException(
                    "Migration file not found: {$name}"
                );
            }

            $migration = $this->resolveMigration($files[$name]);

            if ($useTransaction) {
                $connection->beginTransaction();
            }

            try {
                $migration->down($connection);

                $delete = $connection->prepare(
                    'DELETE FROM ' . self::TABLE .
                    ' WHERE migration = :migration'
                );

                $delete->execute([
                    'migration' => $name,
                ]);

                if ($useTransaction && $connection->inTransaction()) {
                    $connection->commit();
                }

                $rolledBack[] = $name;
            } catch (Throwable $exception) {
                if ($connection->inTransaction()) {
                    $connection->rollBack();
                }

                throw $exception;
            }
        }

        return $rolledBack;
    }

    private function supportsTransactionalDdl(PDO $connection): bool
    {
        return $connection->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    }

    private function createRepository(PDO $connection): void
    {
        $driver = $connection->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $sql = '
                CREATE TABLE IF NOT EXISTS migrations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    migration VARCHAR(255) NOT NULL UNIQUE,
                    batch INTEGER NOT NULL
                )
            ';
        } elseif ($driver === 'mysql') {
            $sql = '
                CREATE TABLE IF NOT EXISTS migrations (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    migration VARCHAR(255) NOT NULL UNIQUE,
                    batch INT NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ';
        } else {
            throw new RuntimeException(
                "Unsupported database driver: {$driver}"
            );
        }

        $connection->exec($sql);
    }

    private function migrationFiles(): array
    {
        $files = [];

        foreach ($this->modules->migrationPaths() as $moduleName => $path) {
            $moduleFiles = glob($path . '/*.php') ?: [];

            sort($moduleFiles);

            foreach ($moduleFiles as $file) {
                $name = basename($file, '.php');

                if (isset($files[$name])) {
                    throw new RuntimeException(
                        "Duplicate migration name: {$name}"
                    );
                }

                $files[$name] = $file;
            }
        }

        ksort($files);

        return $files;
    }

    private function executedMigrations(PDO $connection): array
    {
        $statement = $connection->query(
            'SELECT migration, batch FROM ' . self::TABLE
        );

        $executed = [];

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $executed[$row['migration']] = (int) $row['batch'];
        }

        return $executed;
    }

    private function nextBatch(PDO $connection): int
    {
        $statement = $connection->query(
            'SELECT MAX(batch) FROM ' . self::TABLE
        );

        return ((int) $statement->fetchColumn()) + 1;
    }

    private function resolveMigration(string $file): Migration
    {
        $migration = require $file;

        if (!$migration instanceof Migration) {
            throw new RuntimeException(
                "Invalid migration file: {$file}"
            );
        }

        return $migration;
    }
}
