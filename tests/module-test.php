<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Modules\ModuleManager;
use App\Modules\User\Services\UserService;

$app = require dirname(__DIR__) . '/bootstrap/app.php';

$moduleManager = $app->make(ModuleManager::class);

var_dump($moduleManager->has('User'));

var_dump($moduleManager->get('User')['name'] ?? null);

var_dump(array_keys($moduleManager->all()));

$service = $app->make(UserService::class);

var_dump($service instanceof UserService);

$moduleManager->registerModules();

var_dump(count($moduleManager->all()));
