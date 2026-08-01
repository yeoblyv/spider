<?php

declare(strict_types=1);

namespace Tests\Fixtures\Queue;

use Spider\Queue\JobInterface;

/**
 * Records that it ran (or throws, if configured to) — survives PHP's native
 * serialize()/unserialize() like any plain object, so it round-trips
 * through a real queue driver exactly like an application's own job would.
 * Per docs/testing.md §4.
 */
final class SpyJob implements JobInterface
{
    private bool $handled = false;

    public function __construct(
        public readonly string $label = 'job',
        private readonly bool $shouldFail = false,
    ) {
    }

    public function handle(): void
    {
        if ($this->shouldFail) {
            throw new \RuntimeException("SpyJob \"{$this->label}\" failed as configured.");
        }

        $this->handled = true;
    }

    public function wasHandled(): bool
    {
        return $this->handled;
    }
}
