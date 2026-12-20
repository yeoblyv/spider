<?php

declare(strict_types=1);

namespace Tests\Fixtures\Plugin;

use Spider\Container\ContainerInterface;
use Spider\Plugin\PluginInterface;

/** A plugin discovery cannot instantiate, because its constructor needs an argument. */
final class ConstructorArgumentPlugin implements PluginInterface
{
    public function __construct(public readonly string $name)
    {
    }

    public function register(ContainerInterface $container): void
    {
    }

    public function boot(ContainerInterface $container): void
    {
    }
}
