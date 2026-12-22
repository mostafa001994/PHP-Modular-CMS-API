<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Container\Container;
use App\Core\Providers\ServiceProvider;
use RuntimeException;

class Application
{
    private Container $container;

    private array $providers = [];

    private bool $booted = false;

    public function __construct(
        private readonly array $config
    ) {
        $this->container = new Container();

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

    public function registerProvider(string $providerClass): void
    {
        if ($this->booted) {
            throw new RuntimeException(
                'Cannot register providers after application boot.'
            );
        }

        $provider = $this->make($providerClass);

        if (!$provider instanceof ServiceProvider) {
            throw new RuntimeException(
                "{$providerClass} must implement ServiceProvider."
            );
        }

        $this->providers[] = $provider;

        $provider->register($this);
    }

    public function bootProviders(): void
    {
        if ($this->booted) {
            return;
        }

        foreach ($this->providers as $provider) {
            $provider->boot($this);
        }

        $this->booted = true;
    }
}