<?php

declare(strict_types=1);

namespace App\Modules\Auth\Providers;

use App\Core\Application;
use App\Core\Container\Container;
use App\Core\Database\DatabaseManager;
use App\Core\Providers\ServiceProvider;
use App\Modules\Auth\Contracts\SmsSenderInterface;
use App\Modules\Auth\Repositories\OtpVerificationRepository;
use App\Modules\Auth\Repositories\PersonalAccessTokenRepository;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Services\FakeSmsSender;
use App\Modules\Auth\Services\TokenService;

final class AuthServiceProvider implements ServiceProvider
{
    public function register(Application $app): void
    {
        $app->container()->singleton(
            OtpVerificationRepository::class,
            fn (Container $container): OtpVerificationRepository =>
                new OtpVerificationRepository(
                    $container->make(DatabaseManager::class)
                )
        );

        $app->container()->singleton(
            PersonalAccessTokenRepository::class,
            fn (Container $container): PersonalAccessTokenRepository =>
                new PersonalAccessTokenRepository(
                    $container->make(DatabaseManager::class)
                )
        );

        $app->container()->singleton(
            SmsSenderInterface::class,
            FakeSmsSender::class
        );

        $app->container()->singleton(
            TokenService::class
        );

        $app->container()->singleton(
            AuthService::class
        );
    }

    public function boot(Application $app): void
    {
    }
}