<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Application;
use App\Core\Container\Container;
use App\Core\Database\DatabaseManager;
use App\Core\Database\MigrationManager;
use App\Core\Exceptions\ExceptionHandler;
use App\Core\Http\Request;
use App\Core\Http\Router;
use App\Core\Middleware\TestMiddleware;
use App\Core\Modules\ModuleManager;
use App\Core\Providers\ServiceProvider;

class AppServiceProvider implements ServiceProvider
{
    public function register(Application $app): void
    {
        $container = $app->container();

        $container->singleton(
            ExceptionHandler::class,
            fn (Container $container): ExceptionHandler =>
                new ExceptionHandler(
                    (bool) $app->config('debug', false)
                )
        );

        $container->bind(Request::class);

        $container->bind(Router::class);

        $container->bind(TestMiddleware::class);

        $container->singleton(
            ModuleManager::class,
            fn (Container $container): ModuleManager =>
                new ModuleManager($app)
        );

        $container->singleton(
            DatabaseManager::class,
            fn (Container $container): DatabaseManager =>
                new DatabaseManager(
                    $app->config('database', [])
                )
        );

        $container->singleton(
            MigrationManager::class,
            fn (Container $container): MigrationManager =>
                new MigrationManager(
                    $container->make(DatabaseManager::class),
                    $container->make(ModuleManager::class)
                )
        );
    }

    public function boot(Application $app): void
    {
        // Application boot logic.
    }
}
