<?php

declare(strict_types=1);

use App\Modules\Access\Providers\AccessServiceProvider;

return [
    'name' => 'Access',
    'enabled' => true,
    'providers' => [
        AccessServiceProvider::class,
    ],
    'routes' => __DIR__ . '/Routes/api.php',
    'migrations' => __DIR__ . '/Migrations',
];
