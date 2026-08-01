<?php

declare(strict_types=1);

namespace Spider\Queue;

/** A job a worker just reserved via {@see QueueInterface::pop()}; pass it back to delete() or release() when done with it. */
final readonly class QueuedJob
{
    public function __construct(
        public string $id,
        public JobInterface $job,
        public int $attempts,
        public string $queue,
    ) {
    }
}
