<?php

declare(strict_types=1);

return [
    'name' => 'Auth',
    'enabled' => true,

    'providers' => [],

    'routes' => __DIR__ . '/Routes/api.php',

    'migrations' => __DIR__ . '/Migrations',
];
