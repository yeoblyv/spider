<?php

declare(strict_types=1);

namespace Spider\Queue;

/**
 * The record a driver actually stores/transmits: a job plus the metadata
 * needed to track it (id for lookup, attempts for retry/dead-letter
 * decisions). Serialized via PHP's native serialize() — written and read
 * back only by Spider's own queue drivers, never from request input, the
 * same trust boundary as a cache entry or a session (see FileCache's own
 * docblock for the same point made about its unserialize() use).
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class QueueEnvelope
{
    public function __construct(
        public readonly string $id,
        public readonly JobInterface $job,
        public int $attempts = 0,
    ) {
    }
}
