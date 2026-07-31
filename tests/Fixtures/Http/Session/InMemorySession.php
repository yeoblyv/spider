<?php

declare(strict_types=1);

namespace Tests\Fixtures\Http\Session;

use Spider\Http\Session\SessionInterface;

/** In-memory SessionInterface for tests, per docs/testing.md §4. */
final class InMemorySession implements SessionInterface
{
    /** @var array<string, mixed> */
    private array $data = [];
    private int $regenerations = 0;
    private bool $destroyed = false;

    public function start(): void
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }

    public function has(string $key): bool
    {
        return isset($this->data[$key]);
    }

    public function regenerate(bool $deleteOldSession = true): void
    {
        $this->regenerations++;
    }

    public function destroy(): void
    {
        $this->data = [];
        $this->destroyed = true;
    }

    public function regenerations(): int
    {
        return $this->regenerations;
    }

    public function isDestroyed(): bool
    {
        return $this->destroyed;
    }
}
