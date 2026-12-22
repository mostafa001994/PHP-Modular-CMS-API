<?php

declare(strict_types=1);

namespace App\Core\Database;

use RuntimeException;

class MigrationCreator
{
    public function create(
        string $moduleName,
        string $migrationName
    ): string {
        $this->validateMigrationName($migrationName);

        $moduleFile = $this->findModuleFile($moduleName);

        $module = require $moduleFile;

        if (!is_array($module)) {
            throw new RuntimeException(
                "Invalid module definition: {$moduleFile}"
            );
        }

        if (($module['enabled'] ?? true) !== true) {
            throw new RuntimeException(
                "Module {$moduleName} is disabled."
            );
        }

        $migrationsPath = $module['migrations'] ?? null;

        if (
            !is_string($migrationsPath)
            || trim($migrationsPath) === ''
        ) {
            throw new RuntimeException(
                "Migrations path is not configured for module {$moduleName}."
            );
        }

        if (!is_dir($migrationsPath)) {
            if (!mkdir($migrationsPath, 0775, true) && !is_dir($migrationsPath)) {
                throw new RuntimeException(
                    "Could not create migrations directory: {$migrationsPath}"
                );
            }
        }

        $migrationName = $this->normalizeMigrationName($migrationName);

        $timestamp = date('Y_m_d_His');

        $fileName = "{$timestamp}_{$migrationName}.php";

        $filePath = rtrim($migrationsPath, '/\\')
            . DIRECTORY_SEPARATOR
            . $fileName;

        if (file_exists($filePath)) {
            throw new RuntimeException(
                "Migration file already exists: {$fileName}"
            );
        }

        $content = $this->migrationStub();

        if (file_put_contents($filePath, $content) === false) {
            throw new RuntimeException(
                "Could not create migration file: {$filePath}"
            );
        }

        return $filePath;
    }

    private function findModuleFile(string $moduleName): string
    {
        if (
            $moduleName === ''
            || preg_match('/^[a-zA-Z0-9_-]+$/', $moduleName) !== 1
        ) {
            throw new RuntimeException('Invalid module name.');
        }

        $modulesPath = dirname(__DIR__, 2) . '/Modules';

        $moduleFiles = glob(
            $modulesPath . '/*/module.php'
        ) ?: [];

        foreach ($moduleFiles as $moduleFile) {
            $module = require $moduleFile;

            if (
                is_array($module)
                && ($module['name'] ?? null) === $moduleName
            ) {
                return $moduleFile;
            }
        }

        throw new RuntimeException(
            "Module {$moduleName} was not found."
        );
    }

    private function validateMigrationName(string $name): void
    {
        if (
            trim($name) === ''
            || preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $name) !== 1
        ) {
            throw new RuntimeException(
                'Invalid migration name. Use letters, numbers, underscores or hyphens.'
            );
        }
    }

    private function normalizeMigrationName(string $name): string
    {
        $name = preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $name);

        return strtolower(str_replace('-', '_', $name));
    }

    private function migrationStub(): string
    {
        return <<<'PHP'
<?php

declare(strict_types=1);

use App\Core\Database\Migration;

return new class implements Migration {
    public function up(\PDO $connection): void
    {
        // TODO: Define the database changes.
        throw new LogicException('Migration up() has not been implemented.');
    }

    public function down(\PDO $connection): void
    {
        // TODO: Define how to reverse the database changes.
        throw new LogicException('Migration down() has not been implemented.');
    }
};

PHP;
    }
}
