<?php

declare(strict_types=1);

namespace App\Core\Providers;

use App\Core\Application;

interface ServiceProvider
{
    public function register(Application $app): void;

    public function boot(Application $app): void;
}
