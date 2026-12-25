<?php

declare(strict_types=1);

namespace App\Modules\Media\Providers;

use App\Core\Application;
use App\Core\Providers\ServiceProvider;
use App\Modules\Media\Contracts\StorageDriver;
use App\Modules\Media\Repositories\MediaRepository;
use App\Modules\Media\Services\LocalStorageDriver;

final class MediaServiceProvider implements ServiceProvider
{
    public function register(Application $app): void
    {
        $app->container()->bind(
            MediaRepository::class,
            MediaRepository::class
        );

        $app->container()->singleton(
            StorageDriver::class,
            LocalStorageDriver::class
        );
    }

    public function boot(Application $app): void
    {
    }
}