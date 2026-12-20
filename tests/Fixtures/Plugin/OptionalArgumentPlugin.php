<?php

declare(strict_types=1);

namespace Tests\Fixtures\Plugin;

use Spider\Container\ContainerInterface;
use Spider\Plugin\PluginInterface;

/** A plugin whose constructor has only optional parameters, which discovery accepts. */
final class OptionalArgumentPlugin implements PluginInterface
{
    public function __construct(public readonly string $name = 'optional')
    {
    }

    public function register(ContainerInterface $container): void
    {
    }

    public function boot(ContainerInterface $container): void
    {
    }
}
