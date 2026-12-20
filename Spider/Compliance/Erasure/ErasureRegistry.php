<?php

declare(strict_types=1);

namespace Spider\Compliance\Erasure;

/**
 * In-memory {@see ErasureRegistryInterface}: handlers are registered once
 * (typically at bootstrap, one per module that stores subject-linked data)
 * and invoked, in registration order, whenever {@see erase()} runs.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class ErasureRegistry implements ErasureRegistryInterface
{
    /** @var array<string, callable(string):void> */
    private array $handlers = [];

    public function register(string $domain, callable $handler): void
    {
        $this->handlers[$domain] = $handler;
    }

    public function erase(string $subjectId): void
    {
        foreach ($this->handlers as $handler) {
            $handler($subjectId);
        }
    }
}
