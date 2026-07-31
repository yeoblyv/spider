<?php

declare(strict_types=1);

namespace Spider\Database;

/**
 * Resolves named database connections, lazily and once each, so an
 * application can configure more than one (a read replica, a legacy
 * database, a reporting warehouse) without any code hard-coding which one it
 * talks to. Registered connections are never shared globally: an instance of
 * this class is itself an explicit dependency, injected wherever needed.
 */
final class ConnectionManager
{
    /** @var array<string, callable(): DatabaseInterface> */
    private array $factories = [];
    /** @var array<string, DatabaseInterface> */
    private array $connections = [];

    public function __construct(private readonly string $default = 'default')
    {
    }

    /** @param callable(): DatabaseInterface $factory */
    public function register(string $name, callable $factory): void
    {
        $this->factories[$name] = $factory;
        unset($this->connections[$name]);
    }

    /** @throws \RuntimeException When $name (or the default, if $name is null) is not registered. */
    public function connection(?string $name = null): DatabaseInterface
    {
        $name ??= $this->default;

        if (!isset($this->connections[$name])) {
            if (!isset($this->factories[$name])) {
                throw new \RuntimeException("No database connection registered under name: \"{$name}\"");
            }
            $this->connections[$name] = ($this->factories[$name])();
        }

        return $this->connections[$name];
    }

    public function has(string $name): bool
    {
        return isset($this->factories[$name]);
    }
}
