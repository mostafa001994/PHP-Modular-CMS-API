<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Container\Container;

class Application
{
    private Container $container;

    public function __construct(
        private readonly array $config
    ) {
        $this->container = new Container();

        // Register core instances.
        $this->container->instance(
            Container::class,
            $this->container
        );

        $this->container->instance(
            self::class,
            $this
        );
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function config(
        ?string $key = null,
        mixed $default = null
    ): mixed {
        if ($key === null) {
            return $this->config;
        }

        return $this->config[$key] ?? $default;
    }

    public function make(string $abstract): object
    {
        return $this->container->make($abstract);
    }
}
