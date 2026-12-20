<?php

declare(strict_types=1);

namespace Tests\Unit\Queue;

use PHPUnit\Framework\TestCase;
use Spider\Queue\DeadLetterEntry;
use Spider\Queue\RedisQueue;
use Spider\Queue\RetryPolicy;
use Tests\Fixtures\Clock\MutableClock;
use Tests\Fixtures\Queue\SpyJob;
use Tests\Fixtures\Redis\InMemoryRedisClient;

final class RedisQueueTest extends TestCase
{
    private InMemoryRedisClient $redis;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $this->redis = new InMemoryRedisClient(new MutableClock($this->now));
    }

    private function queue(?MutableClock $clock = null, ?RetryPolicy $retryPolicy = null, int $visibilityTimeoutSeconds = 60): RedisQueue
    {
        return new RedisQueue($this->redis, $clock ?? new MutableClock($this->now), $retryPolicy ?? new RetryPolicy(), $visibilityTimeoutSeconds);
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
        $queue = $this->queue();
        $queue->push(new SpyJob('first'));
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
        self::assertNull($this->redis->hget('queue:default:processing', $popped->id));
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

    public function test_release_with_attempts_exhausted_moves_to_the_dead_letter_list(): void
    {
        $queue = $this->queue(retryPolicy: new RetryPolicy(maxAttempts: 1));
        $queue->push(new SpyJob('a'));
        $popped = $queue->pop();
        self::assertNotNull($popped);

        $queue->release($popped, new \RuntimeException('boom'));

        self::assertNull($queue->pop());

        $raw = $this->redis->lpop('queue:default:dead');
        self::assertNotNull($raw);
        $deadLetter = unserialize($raw);
        self::assertInstanceOf(DeadLetterEntry::class, $deadLetter);
        self::assertSame('default', $deadLetter->queue);
        self::assertStringContainsString('boom', $deadLetter->error);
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

    public function test_undecodable_payloads_are_kept_aside_and_the_next_job_is_delivered(): void
    {
        $this->redis->rpush('queue:default', self::renamedJobPayload());
        $this->redis->rpush('queue:default', 'not a serialized envelope');
        $queue = $this->queue();
        $queue->push(new SpyJob('valid'));

        $popped = $queue->pop();

        self::assertNotNull($popped);
        self::assertInstanceOf(SpyJob::class, $popped->job);
        self::assertSame('valid', $popped->job->label);
        self::assertSame(self::renamedJobPayload(), $this->redis->lpop('queue:default:undecodable'));
        self::assertSame('not a serialized envelope', $this->redis->lpop('queue:default:undecodable'));
    }
}
