<?php

declare(strict_types=1);

namespace App\Modules\Auth\Providers;

use App\Core\Application;
use App\Core\Providers\ServiceProvider;
use App\Modules\Auth\Contracts\SmsSenderInterface;
use App\Modules\Auth\Repositories\OtpVerificationRepository;
use App\Modules\Auth\Services\FakeSmsSender;

final class AuthServiceProvider implements ServiceProvider
{
    public function register(Application $app): void
    {
        $app->container()->bind(
            OtpVerificationRepository::class
        );

        $app->container()->singleton(
            SmsSenderInterface::class,
            FakeSmsSender::class
        );
    }

    public function boot(Application $app): void
    {
    }
}
