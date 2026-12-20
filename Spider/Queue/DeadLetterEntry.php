<?php

declare(strict_types=1);

namespace Spider\Queue;

/**
 * A job that exhausted its retries, as stored by {@see RedisQueue}'s
 * dead-letter list (the DB driver uses dedicated `queue_dead_letters`
 * columns instead — see its migration — so it has no need for this DTO).
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final readonly class DeadLetterEntry
{
    public function __construct(
        public string $id,
        public string $queue,
        public JobInterface $job,
        public int $attempts,
        public string $error,
        public string $failedAt,
    ) {
    }
}
