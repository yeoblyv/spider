<?php

declare(strict_types=1);

namespace Spider\Cache;

use Psr\Clock\ClockInterface;

/**
 * In-memory cache: data lives only for the current process. Useful for
 * tests and for anything scoped to a single request — not a substitute for
 * FileCache when data must survive between requests, since PHP-FPM's
 * shared-nothing model (ADR-0001) gives every request a fresh process.
 */
final class ArrayCache extends AbstractCache
{
    /** @var array<string, array{value: mixed, expiresAt: int|null}> */
    private array $items = [];

    public function __construct(private readonly ClockInterface $clock)
    {
    }

    public function clear(): bool
    {
        $this->items = [];

        return true;
    }

    protected function doGet(string $key, mixed $default): mixed
    {
        return $this->isFresh($key) ? $this->items[$key]['value'] : $default;
    }

    protected function doSet(string $key, mixed $value, ?int $ttlSeconds): bool
    {
        $this->items[$key] = [
            'value' => $value,
            'expiresAt' => $ttlSeconds !== null ? $this->clock->now()->getTimestamp() + $ttlSeconds : null,
        ];

        return true;
    }

    protected function doDelete(string $key): bool
    {
        unset($this->items[$key]);

        return true;
    }

    protected function doHas(string $key): bool
    {
        return $this->isFresh($key);
    }

    private function isFresh(string $key): bool
    {
        if (!isset($this->items[$key])) {
            return false;
        }

        $expiresAt = $this->items[$key]['expiresAt'];
        if ($expiresAt !== null && $expiresAt <= $this->clock->now()->getTimestamp()) {
            unset($this->items[$key]);

            return false;
        }

        return true;
    }
}
