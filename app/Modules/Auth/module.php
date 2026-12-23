<?php

declare(strict_types=1);

use App\Modules\Auth\Providers\AuthServiceProvider;

return [
    'name' => 'Auth',
    'enabled' => true,

    'providers' => [
        AuthServiceProvider::class,
    ],

    'routes' => __DIR__ . '/Routes/api.php',

    'migrations' => __DIR__ . '/Migrations',
];
