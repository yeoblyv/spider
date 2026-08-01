<?php

declare(strict_types=1);

namespace Spider\Queue;

/**
 * A background job queue with at-least-once delivery: retry with backoff on
 * failure, a dead-letter path once retries are exhausted (roadmap §3). Jobs
 * are reserved, not destructively popped, so a worker that crashes mid-job
 * doesn't lose it — see each driver's own visibility-timeout handling.
 */
interface QueueInterface
{
    /** Enqueues $job, available immediately. Returns an opaque id identifying this specific enqueued job. */
    public function push(JobInterface $job, string $queue = 'default'): string;

    /** Enqueues $job, not available until $availableAt. */
    public function later(JobInterface $job, \DateTimeImmutable $availableAt, string $queue = 'default'): string;

    /** Reserves and returns the next available job on $queue, or null if none is ready right now. */
    public function pop(string $queue = 'default'): ?QueuedJob;

    /** Marks $queuedJob as successfully completed, removing it permanently. */
    public function delete(QueuedJob $queuedJob): void;

    /**
     * Returns $queuedJob for another attempt after its retry policy's
     * backoff delay, or — once attempts are exhausted — moves it to the
     * dead-letter queue instead.
     */
    public function release(QueuedJob $queuedJob, \Throwable $failure): void;
}
