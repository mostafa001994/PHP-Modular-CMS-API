<?php

declare(strict_types=1);

use App\Core\Application;
use App\Providers\AppServiceProvider;

$config = require dirname(__DIR__) . '/config/app.php';

// Set application timezone.
date_default_timezone_set($config['timezone']);

// Configure error reporting.
error_reporting(E_ALL);

ini_set(
    'display_errors',
    $config['debug'] ? '1' : '0'
);

ini_set('log_errors', '1');

// Create application.
$app = new Application($config);

// Register application providers.
$app->registerProvider(AppServiceProvider::class);

// Boot all registered providers.
$app->bootProviders();

return $app;