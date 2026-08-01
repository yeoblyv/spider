<?php

declare(strict_types=1);

namespace Tests\Fixtures\Queue;

use Spider\Queue\JobInterface;
use Spider\Queue\QueuedJob;
use Spider\Queue\QueueInterface;

/** Hands out a pre-set list of jobs from pop() and records delete()/release() calls, per docs/testing.md §4. */
final class SpyQueue implements QueueInterface
{
    /** @var list<QueuedJob> */
    private array $toPop;
    /** @var list<string> */
    private array $deleted = [];
    /** @var list<array{QueuedJob, \Throwable}> */
    private array $released = [];
    /** @var list<string> */
    private array $poppedQueues = [];

    /** @param list<QueuedJob> $toPop */
    public function __construct(array $toPop = [])
    {
        $this->toPop = $toPop;
    }

    public function push(JobInterface $job, string $queue = 'default'): string
    {
        return bin2hex(random_bytes(16));
    }

    public function later(JobInterface $job, \DateTimeImmutable $availableAt, string $queue = 'default'): string
    {
        return bin2hex(random_bytes(16));
    }

    public function pop(string $queue = 'default'): ?QueuedJob
    {
        $this->poppedQueues[] = $queue;

        return array_shift($this->toPop);
    }

    public function delete(QueuedJob $queuedJob): void
    {
        $this->deleted[] = $queuedJob->id;
    }

    public function release(QueuedJob $queuedJob, \Throwable $failure): void
    {
        $this->released[] = [$queuedJob, $failure];
    }

    /** @return list<string> */
    public function deletedIds(): array
    {
        return $this->deleted;
    }

    /** @return list<string> */
    public function releasedIds(): array
    {
        return array_map(static fn (array $r): string => $r[0]->id, $this->released);
    }

    /** @return list<string> */
    public function poppedQueues(): array
    {
        return $this->poppedQueues;
    }
}
