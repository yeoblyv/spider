<?php

declare(strict_types=1);

namespace Tests\Fixtures\Plugin;

use Spider\Container\ContainerInterface;
use Spider\Plugin\PluginInterface;

/** A plugin that does nothing, for discovery order tests. */
final class AlphaPlugin implements PluginInterface
{
    public function register(ContainerInterface $container): void
    {
    }

    public function boot(ContainerInterface $container): void
    {
    }
}
