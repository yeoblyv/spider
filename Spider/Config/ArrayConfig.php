<?php

declare(strict_types=1);

namespace Spider\Config;

/** A ConfigInterface backed by an already-merged, plain array — what ConfigCache::load() returns, and directly usable on its own too (e.g. in tests). */
final class ArrayConfig implements ConfigInterface
{
    /** @param array<string, mixed> $settings */
    public function __construct(private readonly array $settings)
    {
    }

    public function get(string $key): mixed
    {
        if (!$this->has($key)) {
            throw new \InvalidArgumentException("Config key '{$key}' not found.");
        }

        return $this->settings[$key];
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->settings);
    }
}
