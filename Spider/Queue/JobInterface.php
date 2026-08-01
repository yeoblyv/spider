<?php

declare(strict_types=1);

namespace Spider\Queue;

/**
 * A unit of background work. Implementations are plain PHP objects —
 * PHP's native serialize()/unserialize() carries a job across the queue
 * boundary (see {@see QueueEnvelope}), so any typed property survives, not
 * just JSON-compatible scalars. A job's own class must stay autoloadable
 * under the same name for as long as anything might still be queued under
 * it — renaming a job class strands any job already enqueued against the
 * old name.
 */
interface JobInterface
{
    public function handle(): void;
}
