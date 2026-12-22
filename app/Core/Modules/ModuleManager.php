<?php

declare(strict_types=1);

namespace App\Core\Modules;

use App\Core\Application;
use RuntimeException;

class ModuleManager
{
    private array $modules = [];

    private bool $loaded = false;

    public function __construct(
        private readonly Application $app
    ) {
    }

    public function registerModules(): void
    {
        if ($this->loaded) {
            return;
        }

        $modulesPath = dirname(__DIR__, 2) . '/Modules';

        if (!is_dir($modulesPath)) {
            $this->loaded = true;
            return;
        }

        $moduleFiles = glob(
            $modulesPath . '/*/module.php'
        ) ?: [];

        foreach ($moduleFiles as $moduleFile) {
            $module = require $moduleFile;

            if (!is_array($module)) {
                throw new RuntimeException(
                    "Invalid module definition: {$moduleFile}"
                );
            }

            $name = $module['name'] ?? null;

            if (!is_string($name) || trim($name) === '') {
                throw new RuntimeException(
                    "Module name is missing: {$moduleFile}"
                );
            }

            if (($module['enabled'] ?? true) !== true) {
                continue;
            }

            if (isset($this->modules[$name])) {
                throw new RuntimeException(
                    "Module {$name} is registered more than once."
                );
            }

            $providers = $module['providers'] ?? [];

            if (!is_array($providers)) {
                throw new RuntimeException(
                    "Invalid providers configuration for module {$name}."
                );
            }

            foreach ($providers as $providerClass) {
                if (
                    !is_string($providerClass)
                    || !class_exists($providerClass)
                ) {
                    throw new RuntimeException(
                        "Invalid provider in module {$name}."
                    );
                }

                $this->app->registerProvider($providerClass);
            }

            $this->modules[$name] = [
                'name' => $name,
                'path' => dirname($moduleFile),
                'providers' => $providers,
            ];
        }

        $this->loaded = true;
    }

    public function all(): array
    {
        return $this->modules;
    }

    public function has(string $name): bool
    {
        return isset($this->modules[$name]);
    }

    public function get(string $name): ?array
    {
        return $this->modules[$name] ?? null;
    }
}
