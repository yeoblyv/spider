<?php

declare(strict_types=1);

namespace Spider\Container;

interface ContainerInterface
{
    /** Register a service factory. When $shared is true the instance is a singleton. */
    public function set(string $id, callable $factory, bool $shared = true): void;

    /** Resolve a service, constructing it lazily on first access. */
    public function get(string $id): mixed;

    /** Whether a service or factory is registered. */
    public function has(string $id): bool;
}
