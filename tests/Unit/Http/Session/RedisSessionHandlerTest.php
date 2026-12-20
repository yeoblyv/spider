<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Session;

use PHPUnit\Framework\TestCase;
use Spider\Http\Session\RedisSessionHandler;
use Tests\Fixtures\Clock\MutableClock;
use Tests\Fixtures\Redis\InMemoryRedisClient;

final class RedisSessionHandlerTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
    }

    public function test_write_then_read_round_trips(): void
    {
        $handler = new RedisSessionHandler(new InMemoryRedisClient(new MutableClock($this->now)));

        $handler->write('sess-1', 'serialized-data');

        self::assertSame('serialized-data', $handler->read('sess-1'));
    }

    public function test_read_of_an_unknown_session_returns_an_empty_string(): void
    {
        $handler = new RedisSessionHandler(new InMemoryRedisClient(new MutableClock($this->now)));

        self::assertSame('', $handler->read('missing'));
    }

    public function test_destroy_removes_the_session(): void
    {
        $handler = new RedisSessionHandler(new InMemoryRedisClient(new MutableClock($this->now)));
        $handler->write('sess-1', 'data');

        $handler->destroy('sess-1');

        self::assertSame('', $handler->read('sess-1'));
    }

    public function test_session_data_expires_after_its_ttl(): void
    {
        $clock = new MutableClock($this->now);
        $handler = new RedisSessionHandler(new InMemoryRedisClient($clock), ttlSeconds: 60);
        $handler->write('sess-1', 'data');

        $clock->set($this->now->modify('+61 seconds'));

        self::assertSame('', $handler->read('sess-1'));
    }

    public function test_a_custom_prefix_keeps_two_handlers_isolated_on_the_same_redis(): void
    {
        $redis = new InMemoryRedisClient(new MutableClock($this->now));
        $a = new RedisSessionHandler($redis, prefix: 'app-a:sess:');
        $b = new RedisSessionHandler($redis, prefix: 'app-b:sess:');

        $a->write('sess-1', 'data-a');
        $b->write('sess-1', 'data-b');

        self::assertSame('data-a', $a->read('sess-1'));
        self::assertSame('data-b', $b->read('sess-1'));
    }

    public function test_open_close_and_gc_are_harmless_no_ops(): void
    {
        $handler = new RedisSessionHandler(new InMemoryRedisClient(new MutableClock($this->now)));

        self::assertTrue($handler->open('/tmp', 'PHPSESSID'));
        self::assertTrue($handler->close());
        self::assertSame(0, $handler->gc(1440));
    }

    public function test_only_ids_with_stored_data_are_valid(): void
    {
        $handler = new RedisSessionHandler(new InMemoryRedisClient(new MutableClock($this->now)));
        $handler->write('issued', 'data');

        self::assertTrue($handler->validateId('issued'));
        self::assertFalse($handler->validateId('planted-by-attacker'));
    }

    public function test_update_timestamp_keeps_an_unchanged_session_alive(): void
    {
        $clock = new MutableClock($this->now);
        $handler = new RedisSessionHandler(new InMemoryRedisClient($clock), ttlSeconds: 60);
        $handler->write('sid', 'data');

        $clock->set($this->now->modify('+50 seconds'));
        self::assertTrue($handler->updateTimestamp('sid', 'data'));
        $clock->set($this->now->modify('+100 seconds'));

        self::assertSame('data', $handler->read('sid'));
    }
}
