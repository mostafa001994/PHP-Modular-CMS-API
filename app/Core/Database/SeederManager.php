<?php

declare(strict_types=1);

namespace App\Core\Database;

use App\Core\Modules\ModuleManager;
use RuntimeException;

final class SeederManager
{
    public function __construct(
        private readonly ModuleManager $moduleManager,
        private readonly \App\Core\Application $app
    ) {
    }

    public function run(?string $moduleName = null): array
    {
        $modules = $this->moduleManager->all();

        if ($moduleName !== null) {
            if (!isset($modules[$moduleName])) {
                throw new RuntimeException(
                    "Module {$moduleName} was not found or is disabled."
                );
            }

            $modules = [
                $moduleName => $modules[$moduleName],
            ];
        }

        $executed = [];

        foreach ($modules as $module) {
            $seedersPath = $module['path'] . '/Seeders';

            if (!is_dir($seedersPath)) {
                continue;
            }

            $seederFiles = glob(
                $seedersPath . '/*.php'
            ) ?: [];

            sort($seederFiles);

            foreach ($seederFiles as $seederFile) {
                $seeder = require $seederFile;

                if (!$seeder instanceof SeederInterface) {
                    throw new RuntimeException(
                        "Invalid seeder file: {$seederFile}"
                    );
                }

                $seeder->run($this->app);

                $executed[] = $module['name']
                    . ': '
                    . basename($seederFile);
            }
        }

        return $executed;
    }
}