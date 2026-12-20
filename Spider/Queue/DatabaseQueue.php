<?php

declare(strict_types=1);

namespace Spider\Queue;

use Psr\Clock\ClockInterface;
use Spider\Database\DatabaseInterface;
use Spider\Database\Query;

/**
 * A database-backed {@see QueueInterface} (roadmap §3's "at least DB and
 * Redis drivers"). See Migrations/ for the `queue_jobs`/`queue_dead_letters`
 * tables this expects.
 *
 * A row whose payload cannot be decoded (a renamed job class, corrupt data)
 * moves to `queue_dead_letters` with an error naming the problem, and pop()
 * goes on to the next row.
 *
 * Jobs are popped oldest first by availability time. Jobs that become
 * available in the same second are popped in an unspecified order.
 *
 * pop()'s concurrency safety is best-effort, not as strong as a driver-level
 * `SELECT ... FOR UPDATE SKIP LOCKED` (MySQL 8+ only — SQLite has no
 * row-level locking at all, and this framework runs tests against SQLite):
 * it selects the oldest eligible candidate, then updates it conditionally
 * on still being eligible. If another worker reserved it in between, the
 * UPDATE's row count is 0 and this call reports nothing available rather
 * than double-processing; a later pop() picks the job up on a subsequent
 * attempt instead.
 */
final class DatabaseQueue implements QueueInterface
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';
    private const MAX_UNDECODABLE_PER_POP = 10;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly ClockInterface $clock,
        private readonly RetryPolicy $retryPolicy = new RetryPolicy(),
        private readonly int $visibilityTimeoutSeconds = 60,
    ) {
    }

    public function push(JobInterface $job, string $queue = 'default'): string
    {
        return $this->insert($job, $queue, $this->clock->now());
    }

    public function later(JobInterface $job, \DateTimeImmutable $availableAt, string $queue = 'default'): string
    {
        return $this->insert($job, $queue, $availableAt);
    }

    public function pop(string $queue = 'default'): ?QueuedJob
    {
        // A row whose payload cannot be decoded is dead-lettered and the next
        // row is tried, so one bad job never blocks or crashes the worker.
        for ($attempt = 0; $attempt < self::MAX_UNDECODABLE_PER_POP; $attempt++) {
            $result = $this->reserveNext($queue);
            if (!$result instanceof UndecodableJobException) {
                return $result;
            }
        }

        return null;
    }

    /** Reserve the next due row; an undecodable row is dead-lettered and its error returned. */
    private function reserveNext(string $queue): QueuedJob|UndecodableJobException|null
    {
        $now = $this->clock->now();
        $nowFormatted = $this->format($now);
        $visibilityCutoff = $this->format($now->modify("-{$this->visibilityTimeoutSeconds} seconds"));

        $row = $this->db->query(
            'SELECT id, payload, attempts FROM queue_jobs ' .
            'WHERE queue = ? AND available_at <= ? AND (reserved_at IS NULL OR reserved_at <= ?) ' .
            'ORDER BY available_at ASC LIMIT 1',
            [$queue, $nowFormatted, $visibilityCutoff]
        )->fetch();

        if ($row === false) {
            return null;
        }

        $attempts = (int)$row['attempts'] + 1;

        $reserved = $this->db->query(
            'UPDATE queue_jobs SET attempts = ?, reserved_at = ? ' .
            'WHERE id = ? AND (reserved_at IS NULL OR reserved_at <= ?)',
            [$attempts, $nowFormatted, $row['id'], $visibilityCutoff]
        )->rowCount();

        if ($reserved === 0) {
            // Another worker won the race for this row between our SELECT
            // and UPDATE; leave it for whichever pop() call reserved it.
            return null;
        }

        try {
            $job = JobPayload::decodeJob((string)$row['payload']);
        } catch (UndecodableJobException $e) {
            $this->moveUndecodableToDeadLetter((string)$row['id'], $queue, (string)$row['payload'], $attempts, $e);

            return $e;
        }

        return new QueuedJob((string)$row['id'], $job, $attempts, $queue);
    }

    public function delete(QueuedJob $queuedJob): void
    {
        $this->db->query('DELETE FROM queue_jobs WHERE id = ?', [$queuedJob->id]);
    }

    public function release(QueuedJob $queuedJob, \Throwable $failure): void
    {
        if (!$this->retryPolicy->hasAttemptsLeft($queuedJob->attempts)) {
            $this->moveToDeadLetter($queuedJob, $failure);

            return;
        }

        $delaySeconds = $this->retryPolicy->nextAttemptDelaySeconds($queuedJob->attempts);
        $availableAt = $this->format($this->clock->now()->modify("+{$delaySeconds} seconds"));

        $this->db->query(
            'UPDATE queue_jobs SET available_at = ?, reserved_at = NULL WHERE id = ?',
            [$availableAt, $queuedJob->id]
        );
    }

    private function insert(JobInterface $job, string $queue, \DateTimeImmutable $availableAt): string
    {
        $id = bin2hex(random_bytes(16));

        (new Query($this->db))->table('queue_jobs')->insert([
            'id' => $id,
            'queue' => $queue,
            'payload' => serialize($job),
            'attempts' => 0,
            'available_at' => $this->format($availableAt),
            'reserved_at' => null,
            'created_at' => $this->format($this->clock->now()),
        ]);

        return $id;
    }

    private function moveUndecodableToDeadLetter(string $id, string $queue, string $payload, int $attempts, UndecodableJobException $error): void
    {
        $this->db->transaction(function () use ($id, $queue, $payload, $attempts, $error): void {
            (new Query($this->db))->table('queue_dead_letters')->insert([
                'id' => $id,
                'queue' => $queue,
                'payload' => $payload,
                'attempts' => $attempts,
                'error' => $error->getMessage(),
                'failed_at' => $this->format($this->clock->now()),
            ]);
            $this->db->query('DELETE FROM queue_jobs WHERE id = ?', [$id]);
        });
    }

    private function moveToDeadLetter(QueuedJob $queuedJob, \Throwable $failure): void
    {
        $this->db->transaction(function () use ($queuedJob, $failure): void {
            (new Query($this->db))->table('queue_dead_letters')->insert([
                'id' => $queuedJob->id,
                'queue' => $queuedJob->queue,
                'payload' => serialize($queuedJob->job),
                'attempts' => $queuedJob->attempts,
                'error' => (string)$failure,
                'failed_at' => $this->format($this->clock->now()),
            ]);
            $this->db->query('DELETE FROM queue_jobs WHERE id = ?', [$queuedJob->id]);
        });
    }

    private function format(\DateTimeImmutable $dt): string
    {
        return $dt->setTimezone(new \DateTimeZone('UTC'))->format(self::DATE_FORMAT);
    }
}
