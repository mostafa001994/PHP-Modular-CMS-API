<?php

declare(strict_types=1);

use App\Modules\User\Providers\UserServiceProvider;

return [
    'name' => 'User',
    'enabled' => true,

    'providers' => [
        UserServiceProvider::class,
    ],

    'routes' => __DIR__ . '/Routes/api.php',

    'migrations' => __DIR__ . '/Migrations',
];
