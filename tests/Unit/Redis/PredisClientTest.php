<?php

declare(strict_types=1);

namespace Tests\Unit\Redis;

use PHPUnit\Framework\TestCase;
use Predis\ClientInterface;
use Spider\Redis\PredisClient;

/**
 * Predis dispatches every Redis command through __call(), so exercising
 * this adapter means asserting on __call() directly rather than on a named
 * method — see PredisClient's own docblock for why. No real Redis server is
 * reachable in this environment; these tests pin down the *argument shape*
 * each method translates to, not end-to-end behavior against a live server.
 */
final class PredisClientTest extends TestCase
{
    public function test_get_forwards_the_key(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('get', ['key'])->willReturn('value');

        self::assertSame('value', (new PredisClient($mock))->get('key'));
    }

    public function test_get_returns_null_for_a_missing_key(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->method('__call')->willReturn(null);

        self::assertNull((new PredisClient($mock))->get('key'));
    }

    public function test_set_forwards_the_key_and_value(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('set', ['key', 'value']);

        (new PredisClient($mock))->set('key', 'value');
    }

    public function test_setex_forwards_key_seconds_and_value(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('setex', ['key', 60, 'value']);

        (new PredisClient($mock))->setex('key', 60, 'value');
    }

    public function test_del_forwards_every_key_as_one_array_argument(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('del', [['a', 'b']])->willReturn(2);

        self::assertSame(2, (new PredisClient($mock))->del('a', 'b'));
    }

    public function test_del_with_no_keys_never_calls_redis(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->never())->method('__call');

        self::assertSame(0, (new PredisClient($mock))->del());
    }

    public function test_exists_is_true_for_a_positive_count(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->method('__call')->willReturn(1);

        self::assertTrue((new PredisClient($mock))->exists('key'));
    }

    public function test_exists_is_false_for_zero(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->method('__call')->willReturn(0);

        self::assertFalse((new PredisClient($mock))->exists('key'));
    }

    public function test_incr_forwards_the_key(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('incr', ['counter'])->willReturn(5);

        self::assertSame(5, (new PredisClient($mock))->incr('counter'));
    }

    public function test_expire_forwards_key_and_seconds(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('expire', ['key', 60]);

        (new PredisClient($mock))->expire('key', 60);
    }

    public function test_rpush_wraps_the_value_in_an_array(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('rpush', ['queue', ['payload']]);

        (new PredisClient($mock))->rpush('queue', 'payload');
    }

    public function test_lpop_forwards_the_key(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('lpop', ['queue'])->willReturn('payload');

        self::assertSame('payload', (new PredisClient($mock))->lpop('queue'));
    }

    public function test_hset_forwards_key_field_and_value(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('hset', ['hash', 'field', 'value']);

        (new PredisClient($mock))->hset('hash', 'field', 'value');
    }

    public function test_hget_forwards_key_and_field(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('hget', ['hash', 'field'])->willReturn('value');

        self::assertSame('value', (new PredisClient($mock))->hget('hash', 'field'));
    }

    public function test_hdel_wraps_the_field_in_an_array(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('hdel', ['hash', ['field']]);

        (new PredisClient($mock))->hdel('hash', 'field');
    }

    public function test_zadd_passes_a_member_to_score_map(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('zadd', ['zset', ['member' => 1.5]]);

        (new PredisClient($mock))->zadd('zset', 1.5, 'member');
    }

    public function test_zrem_forwards_the_member(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('zrem', ['zset', 'member']);

        (new PredisClient($mock))->zrem('zset', 'member');
    }

    public function test_zrangebyscore_forwards_min_and_max_as_strings(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('zrangebyscore', ['zset', '0', '100'])->willReturn(['a', 'b']);

        self::assertSame(['a', 'b'], (new PredisClient($mock))->zrangebyscore('zset', 0.0, 100.0));
    }

    public function test_keys_forwards_the_pattern(): void
    {
        $mock = $this->createMock(ClientInterface::class);
        $mock->expects($this->once())->method('__call')->with('keys', ['cache:*'])->willReturn(['cache:a', 'cache:b']);

        self::assertSame(['cache:a', 'cache:b'], (new PredisClient($mock))->keys('cache:*'));
    }
}
