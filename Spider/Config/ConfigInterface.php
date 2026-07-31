<?php

declare(strict_types=1);

namespace Spider\Config;

/**
 * Read access to application configuration values.
 */
interface ConfigInterface
{
    /** @throws \InvalidArgumentException When the key is not defined. */
    public function get(string $key): mixed;

    public function has(string $key): bool;
}
