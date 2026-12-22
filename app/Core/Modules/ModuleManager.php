<?php

declare(strict_types=1);

namespace App\Core\Modules;

use App\Core\Application;
use App\Core\Http\Router;
use RuntimeException;

class ModuleManager
{
    private array $modules = [];

    private bool $loaded = false;

    private bool $routesRegistered = false;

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

            $routesFile = $module['routes'] ?? null;

            if (
                $routesFile !== null
                && !is_string($routesFile)
            ) {
                throw new RuntimeException(
                    "Invalid routes configuration for module {$name}."
                );
            }

            $migrationsPath = $module['migrations'] ?? null;

            if (
                $migrationsPath !== null
                && !is_string($migrationsPath)
            ) {
                throw new RuntimeException(
                    "Invalid migrations configuration for module {$name}."
                );
            }

            $this->modules[$name] = [
                'name' => $name,
                'path' => dirname($moduleFile),
                'providers' => $providers,
                'routes' => $routesFile,
                'migrations' => $migrationsPath,
            ];
        }

        $this->loaded = true;
    }

    public function registerRoutes(Router $router): void
    {
        if ($this->routesRegistered) {
            return;
        }

        $this->registerModules();

        foreach ($this->modules as $module) {
            $routesFile = $module['routes'];

            if ($routesFile === null) {
                continue;
            }

            if (!is_file($routesFile)) {
                throw new RuntimeException(
                    "Routes file not found for module {$module['name']}: {$routesFile}"
                );
            }

            $registerRoutes = require $routesFile;

            if (!is_callable($registerRoutes)) {
                throw new RuntimeException(
                    "Invalid routes file for module {$module['name']}: {$routesFile}"
                );
            }

            $registerRoutes($router, $this->app);
        }

        $this->routesRegistered = true;
    }

    public function migrationPaths(): array
    {
        $this->registerModules();

        $paths = [];

        foreach ($this->modules as $module) {
            $path = $module['migrations'];

            if ($path === null) {
                continue;
            }

            if (!is_dir($path)) {
                throw new RuntimeException(
                    "Migrations directory not found for module {$module['name']}: {$path}"
                );
            }

            $paths[$module['name']] = $path;
        }

        return $paths;
    }

    public function all(): array
    {
        $this->registerModules();

        return $this->modules;
    }

    public function has(string $name): bool
    {
        $this->registerModules();

        return isset($this->modules[$name]);
    }

    public function get(string $name): ?array
    {
        $this->registerModules();

        return $this->modules[$name] ?? null;
    }
}
