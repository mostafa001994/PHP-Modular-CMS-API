<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Application;
use App\Core\Container\Container;
use App\Core\Exceptions\ExceptionHandler;
use App\Core\Http\Request;
use App\Core\Http\Router;

$app = require dirname(__DIR__) . '/bootstrap/app.php';

$container = $app->container();

var_dump($app instanceof Application);

var_dump($container instanceof Container);

var_dump(
    $container === $app->make(Container::class)
);

var_dump(
    $app === $app->make(Application::class)
);

var_dump(
    $app->config('timezone') === 'Asia/Tehran'
);

var_dump(
    $app->make(Request::class) instanceof Request
);

var_dump(
    $app->make(Router::class) instanceof Router
);

var_dump(
    $app->make(ExceptionHandler::class)
        === $app->make(ExceptionHandler::class)
);
