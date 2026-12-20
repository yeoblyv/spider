<?php

declare(strict_types=1);

namespace Tests\Integration\Queue;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Queue\DatabaseQueue;
use Spider\Queue\RetryPolicy;
use Tests\Fixtures\Clock\MutableClock;
use Tests\Fixtures\Database\TestDatabase;
use Tests\Fixtures\Queue\SpyJob;

final class DatabaseQueueTest extends TestCase
{
    private DatabaseInterface $db;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();
        $registry = new MigrationRegistry();
        $registry->addPath(__DIR__ . '/../../../Spider/Queue/Migrations');
        (new MigrationRunner($this->db, $registry))->up();

        $this->now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->db);
    }

    private function queue(?MutableClock $clock = null, ?RetryPolicy $retryPolicy = null, int $visibilityTimeoutSeconds = 60): DatabaseQueue
    {
        return new DatabaseQueue($this->db, $clock ?? new MutableClock($this->now), $retryPolicy ?? new RetryPolicy(), $visibilityTimeoutSeconds);
    }

    public function test_a_pushed_job_can_be_popped(): void
    {
        $queue = $this->queue();
        $queue->push(new SpyJob('a'));

        $popped = $queue->pop();

        self::assertNotNull($popped);
        self::assertInstanceOf(SpyJob::class, $popped->job);
        self::assertSame('a', $popped->job->label);
        self::assertSame(1, $popped->attempts);
    }

    public function test_popping_an_empty_queue_returns_null(): void
    {
        self::assertNull($this->queue()->pop());
    }

    public function test_a_delayed_job_is_not_available_until_its_time(): void
    {
        $clock = new MutableClock($this->now);
        $queue = $this->queue($clock);
        $queue->later(new SpyJob('a'), $this->now->modify('+1 hour'));

        self::assertNull($queue->pop());

        $clock->set($this->now->modify('+1 hour'));
        self::assertNotNull($queue->pop());
    }

    public function test_jobs_pop_in_fifo_order(): void
    {
        // Jobs that become available in the same second have no defined
        // order, so the two pushes are a second apart.
        $clock = new MutableClock($this->now);
        $queue = $this->queue($clock);
        $queue->push(new SpyJob('first'));
        $clock->set($this->now->modify('+1 second'));
        $queue->push(new SpyJob('second'));

        $first = $queue->pop();
        $second = $queue->pop();

        self::assertNotNull($first);
        self::assertNotNull($second);
        self::assertInstanceOf(SpyJob::class, $first->job);
        self::assertInstanceOf(SpyJob::class, $second->job);
        self::assertSame('first', $first->job->label);
        self::assertSame('second', $second->job->label);
    }

    public function test_delete_removes_the_job_permanently(): void
    {
        $queue = $this->queue();
        $queue->push(new SpyJob('a'));
        $popped = $queue->pop();
        self::assertNotNull($popped);

        $queue->delete($popped);

        self::assertNull($queue->pop());
    }

    public function test_release_with_attempts_left_requeues_after_the_backoff_delay(): void
    {
        $clock = new MutableClock($this->now);
        $queue = $this->queue($clock, new RetryPolicy(maxAttempts: 3, baseDelaySeconds: 10));
        $queue->push(new SpyJob('a'));
        $popped = $queue->pop();
        self::assertNotNull($popped);

        $queue->release($popped, new \RuntimeException('boom'));

        self::assertNull($queue->pop());
        $clock->set($this->now->modify('+11 seconds'));
        self::assertNotNull($queue->pop());
    }

    public function test_release_with_attempts_exhausted_moves_to_the_dead_letter_table(): void
    {
        $queue = $this->queue(retryPolicy: new RetryPolicy(maxAttempts: 1));
        $queue->push(new SpyJob('a'));
        $popped = $queue->pop();
        self::assertNotNull($popped);

        $queue->release($popped, new \RuntimeException('boom'));

        self::assertNull($queue->pop());
        $deadLetter = $this->db->query('SELECT * FROM queue_dead_letters')->fetch();
        self::assertNotFalse($deadLetter);
        self::assertSame('default', $deadLetter['queue']);
        self::assertStringContainsString('boom', $deadLetter['error']);
    }

    public function test_different_queues_are_independent(): void
    {
        $queue = $this->queue();
        $queue->push(new SpyJob('a'), 'emails');

        self::assertNull($queue->pop('default'));
        self::assertNotNull($queue->pop('emails'));
    }

    public function test_a_reservation_past_the_visibility_timeout_becomes_poppable_again(): void
    {
        $clock = new MutableClock($this->now);
        $queue = $this->queue($clock, visibilityTimeoutSeconds: 30);
        $queue->push(new SpyJob('a'));
        $firstPop = $queue->pop();
        self::assertNotNull($firstPop);

        // A still-reserved job is not re-popped in the meantime — see
        // test_an_already_reserved_job_is_not_popped_again(). Simulates a
        // worker that crashed after reserving but before deleting/releasing.
        $clock->set($this->now->modify('+31 seconds'));
        $secondPop = $queue->pop();

        self::assertNotNull($secondPop);
        self::assertSame(2, $secondPop->attempts);
    }

    public function test_an_already_reserved_job_is_not_popped_again(): void
    {
        $queue = $this->queue();
        $queue->push(new SpyJob('a'));
        $queue->pop();

        self::assertNull($queue->pop());
    }

    /** A serialized job whose class no longer exists, with the length prefix fixed. */
    private static function renamedJobPayload(): string
    {
        $payload = serialize(new SpyJob('renamed'));
        $old = 'O:' . strlen(SpyJob::class) . ':"' . SpyJob::class . '"';
        $new = 'O:' . strlen('App\\Jobs\\RemovedJob') . ':"App\\Jobs\\RemovedJob"';

        return str_replace($old, $new, $payload);
    }

    public function test_undecodable_rows_are_dead_lettered_and_the_next_job_is_delivered(): void
    {
        $this->db->query(
            'INSERT INTO queue_jobs (id, queue, payload, attempts, available_at, reserved_at, created_at) VALUES (?, ?, ?, 0, ?, NULL, ?), (?, ?, ?, 0, ?, NULL, ?)',
            [
                'renamed', 'default', self::renamedJobPayload(), '2025-12-31 23:59:58', '2025-12-31 23:59:58',
                'corrupt', 'default', 'not a serialized job', '2025-12-31 23:59:59', '2025-12-31 23:59:59',
            ],
        );
        $queue = $this->queue();
        $queue->push(new SpyJob('valid'));

        $popped = $queue->pop();

        self::assertNotNull($popped);
        self::assertInstanceOf(SpyJob::class, $popped->job);
        self::assertSame('valid', $popped->job->label);
        $dead = $this->db->query('SELECT id, error FROM queue_dead_letters ORDER BY id')->fetchAll();
        self::assertSame(['corrupt', 'renamed'], array_column($dead, 'id'));
        self::assertStringContainsString('Undecodable job payload', (string) $dead[1]['error']);
        self::assertStringContainsString('App\\Jobs\\RemovedJob', (string) $dead[1]['error']);
        self::assertStringNotContainsString('renamed', (string) $dead[1]['error']);
        self::assertSame(1, (int) $this->db->query('SELECT COUNT(*) FROM queue_jobs')->fetchColumn());
    }

    public function test_a_queue_with_only_undecodable_rows_reports_nothing_available(): void
    {
        $this->db->query(
            'INSERT INTO queue_jobs (id, queue, payload, attempts, available_at, reserved_at, created_at) VALUES (?, ?, ?, 0, ?, NULL, ?)',
            ['corrupt', 'default', 'garbage', '2025-12-31 23:59:59', '2025-12-31 23:59:59'],
        );

        self::assertNull($this->queue()->pop());
        self::assertSame(0, (int) $this->db->query('SELECT COUNT(*) FROM queue_jobs')->fetchColumn());
    }
}
