<?php

declare(strict_types=1);

namespace Tests\Fixtures\Plugin;

use Spider\Plugin\PluginInterface;

/** Implements PluginInterface but cannot be instantiated. */
abstract class AbstractFixturePlugin implements PluginInterface
{
}
