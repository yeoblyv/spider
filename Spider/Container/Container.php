<?php

declare(strict_types=1);

namespace Spider\Container;

final class Container implements ContainerInterface
{
    /** @var array<string, callable(self):mixed> */
    private array $factories = [];
    /** @var array<string, mixed> */
    private array $instances = [];
    /** @var array<string, bool> */
    private array $shared = [];

    public function set(string $id, callable $factory, bool $shared = true): void
    {
        $this->factories[$id] = $factory;
        $this->shared[$id] = $shared;
        unset($this->instances[$id]);
    }

    public function get(string $id): mixed
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }
        if (!isset($this->factories[$id])) {
            throw new \RuntimeException("Service not found: {$id}");
        }
        $obj = ($this->factories[$id])($this);
        if ($this->shared[$id] ?? true) {
            $this->instances[$id] = $obj;
        }
        return $obj;
    }

    public function has(string $id): bool
    {
        return isset($this->instances[$id]) || isset($this->factories[$id]);
    }
}
