<?php

declare(strict_types=1);

namespace App\Modules\User\Providers;

use App\Core\Application;
use App\Core\Providers\ServiceProvider;
use App\Modules\User\Services\UserService;

class UserServiceProvider implements ServiceProvider
{
    public function register(Application $app): void
    {
        $app->container()->bind(UserService::class);
    }

    public function boot(Application $app): void
    {
        // User module boot logic.
    }
}
