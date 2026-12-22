<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Application;
use App\Core\Container\Container;
use App\Core\Exceptions\ExceptionHandler;
use App\Core\Http\Request;
use App\Core\Http\Router;
use App\Core\Middleware\TestMiddleware;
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
    }

    public function boot(Application $app): void
    {
        // Application bootstrapping logic can be added here.
    }
}
