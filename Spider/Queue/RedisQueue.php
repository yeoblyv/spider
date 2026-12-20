<?php

declare(strict_types=1);

namespace Spider\Queue;

use Psr\Clock\ClockInterface;
use Spider\Redis\RedisClientInterface;

/**
 * A Redis-backed {@see QueueInterface} (roadmap §3's "at least DB and Redis
 * drivers"), using Redis's own data structures rather than SQL:
 *
 * - `queue:{name}`             LIST   ready jobs (RPUSH/LPOP, FIFO)
 * - `queue:{name}:delayed`     ZSET   not-yet-due jobs, score = available-at unix timestamp
 * - `queue:{name}:processing`  HASH   in-flight reservations, id => serialized QueueEnvelope
 * - `queue:{name}:reserved`    ZSET   in-flight reservations, id => reservation-expiry unix timestamp
 * - `queue:{name}:dead`        LIST   exhausted-retry jobs, serialized DeadLetterEntry
 * - `queue:{name}:undecodable` LIST   raw payloads that could not be decoded (renamed job class, corrupt data)
 *
 * As with {@see DatabaseQueue}, moving due/expired entries between these
 * structures is a best-effort sweep done from pop() rather than a single
 * atomic operation — Redis has no cross-key transaction that conditionally
 * moves an element based on another key's state (short of Lua scripting,
 * which this client abstraction does not expose). A pop() that races another
 * worker's pop() on the same due delayed job or expired reservation can very
 * rarely double-promote it into the ready list; the job itself still only
 * gets reserved by one pop() thereafter, since LPOP is atomic.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class RedisQueue implements QueueInterface
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';
    private const MAX_UNDECODABLE_PER_POP = 10;

    public function __construct(
        private readonly RedisClientInterface $redis,
        private readonly ClockInterface $clock,
        private readonly RetryPolicy $retryPolicy = new RetryPolicy(),
        private readonly int $visibilityTimeoutSeconds = 60,
    ) {
    }

    public function push(JobInterface $job, string $queue = 'default'): string
    {
        $envelope = new QueueEnvelope(bin2hex(random_bytes(16)), $job);
        $this->redis->rpush($this->readyKey($queue), serialize($envelope));

        return $envelope->id;
    }

    public function later(JobInterface $job, \DateTimeImmutable $availableAt, string $queue = 'default'): string
    {
        $envelope = new QueueEnvelope(bin2hex(random_bytes(16)), $job);
        $this->redis->zadd($this->delayedKey($queue), (float)$availableAt->getTimestamp(), serialize($envelope));

        return $envelope->id;
    }

    public function pop(string $queue = 'default'): ?QueuedJob
    {
        $now = $this->clock->now()->getTimestamp();
        $this->promoteDueDelayedJobs($queue, $now);
        $this->recoverExpiredReservations($queue, $now);

        $envelope = null;
        for ($attempt = 0; $attempt < self::MAX_UNDECODABLE_PER_POP && $envelope === null; $attempt++) {
            $raw = $this->redis->lpop($this->readyKey($queue));
            if ($raw === null) {
                return null;
            }

            try {
                $envelope = JobPayload::decodeEnvelope($raw);
            } catch (UndecodableJobException) {
                // Kept, not dropped, so an operator can inspect or replay it.
                $this->redis->rpush($this->undecodableKey($queue), $raw);
            }
        }
        if ($envelope === null) {
            return null;
        }
        $envelope->attempts++;

        $this->redis->hset($this->processingKey($queue), $envelope->id, serialize($envelope));
        $this->redis->zadd($this->reservedKey($queue), (float)($now + $this->visibilityTimeoutSeconds), $envelope->id);

        return new QueuedJob($envelope->id, $envelope->job, $envelope->attempts, $queue);
    }

    public function delete(QueuedJob $queuedJob): void
    {
        $this->forgetReservation($queuedJob);
    }

    public function release(QueuedJob $queuedJob, \Throwable $failure): void
    {
        $this->forgetReservation($queuedJob);

        if (!$this->retryPolicy->hasAttemptsLeft($queuedJob->attempts)) {
            $deadLetter = new DeadLetterEntry(
                $queuedJob->id,
                $queuedJob->queue,
                $queuedJob->job,
                $queuedJob->attempts,
                (string)$failure,
                $this->format($this->clock->now())
            );
            $this->redis->rpush($this->deadKey($queuedJob->queue), serialize($deadLetter));

            return;
        }

        $delaySeconds = $this->retryPolicy->nextAttemptDelaySeconds($queuedJob->attempts);
        $availableAt = $this->clock->now()->getTimestamp() + $delaySeconds;
        $envelope = new QueueEnvelope($queuedJob->id, $queuedJob->job, $queuedJob->attempts);
        $this->redis->zadd($this->delayedKey($queuedJob->queue), (float)$availableAt, serialize($envelope));
    }

    private function promoteDueDelayedJobs(string $queue, int $now): void
    {
        $delayedKey = $this->delayedKey($queue);
        foreach ($this->redis->zrangebyscore($delayedKey, -INF, (float)$now) as $raw) {
            $this->redis->rpush($this->readyKey($queue), $raw);
            $this->redis->zrem($delayedKey, $raw);
        }
    }

    private function recoverExpiredReservations(string $queue, int $now): void
    {
        $reservedKey = $this->reservedKey($queue);
        $processingKey = $this->processingKey($queue);

        foreach ($this->redis->zrangebyscore($reservedKey, -INF, (float)$now) as $id) {
            $raw = $this->redis->hget($processingKey, $id);
            if ($raw !== null) {
                $this->redis->rpush($this->readyKey($queue), $raw);
                $this->redis->hdel($processingKey, $id);
            }
            $this->redis->zrem($reservedKey, $id);
        }
    }

    private function forgetReservation(QueuedJob $queuedJob): void
    {
        $this->redis->hdel($this->processingKey($queuedJob->queue), $queuedJob->id);
        $this->redis->zrem($this->reservedKey($queuedJob->queue), $queuedJob->id);
    }

    private function readyKey(string $queue): string
    {
        return "queue:{$queue}";
    }

    private function delayedKey(string $queue): string
    {
        return "queue:{$queue}:delayed";
    }

    private function processingKey(string $queue): string
    {
        return "queue:{$queue}:processing";
    }

    private function reservedKey(string $queue): string
    {
        return "queue:{$queue}:reserved";
    }

    private function deadKey(string $queue): string
    {
        return "queue:{$queue}:dead";
    }

    private function undecodableKey(string $queue): string
    {
        return $this->readyKey($queue) . ':undecodable';
    }

    private function format(\DateTimeImmutable $dt): string
    {
        return $dt->setTimezone(new \DateTimeZone('UTC'))->format(self::DATE_FORMAT);
    }
}
