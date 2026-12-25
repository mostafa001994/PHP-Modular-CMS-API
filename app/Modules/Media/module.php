<?php

declare(strict_types=1);

use App\Modules\Media\Providers\MediaServiceProvider;

return [
    'name' => 'Media',
    'enabled' => true,

    'providers' => [
        MediaServiceProvider::class,
    ],

    'routes' => null,

    'migrations' => __DIR__ . '/Migrations',
];