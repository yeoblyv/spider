<?php

declare(strict_types=1);

namespace Tests\Fixtures\Http\Session;

use Spider\Http\Session\SessionInterface;

/**
 * A session that throws on any use, for code that must not read, write or
 * start the session.
 */
final class UnusableSession implements SessionInterface
{
    public function start(): void
    {
        self::fail(__FUNCTION__);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        self::fail(__FUNCTION__);
    }

    public function set(string $key, mixed $value): void
    {
        self::fail(__FUNCTION__);
    }

    public function remove(string $key): void
    {
        self::fail(__FUNCTION__);
    }

    public function has(string $key): bool
    {
        self::fail(__FUNCTION__);
    }

    public function regenerate(bool $deleteOldSession = true): void
    {
        self::fail(__FUNCTION__);
    }

    public function destroy(): void
    {
        self::fail(__FUNCTION__);
    }

    private static function fail(string $method): never
    {
        throw new \LogicException("The session must not be used, but {$method}() was called.");
    }
}
