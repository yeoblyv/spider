<?php

declare(strict_types=1);

namespace Tests\Integration\Security\Auth\Throttle;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Security\Auth\Throttle\DatabaseThrottleStore;
use Tests\Fixtures\Database\TestDatabase;

final class DatabaseThrottleStoreTest extends TestCase
{
    private DatabaseInterface $db;
    private DatabaseThrottleStore $store;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();

        $registry = new MigrationRegistry();
        $registry->addPath(__DIR__ . '/../../../../../Spider/Security/Auth/Throttle/Migrations');
        (new MigrationRunner($this->db, $registry))->up();

        $this->store = new DatabaseThrottleStore($this->db);
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->db);
    }

    public function test_an_unknown_key_returns_null(): void
    {
        self::assertNull($this->store->get('k'));
    }

    public function test_increment_creates_and_then_updates_state(): void
    {
        $when = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');

        $this->store->increment('k', $when);
        $state = $this->store->increment('k', $when->modify('+1 second'));

        self::assertSame(2, $state->attempts);
        self::assertSame($when->modify('+1 second')->getTimestamp(), $state->lastAttemptAt->getTimestamp());
    }

    public function test_get_reflects_the_persisted_state(): void
    {
        $when = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $this->store->increment('k', $when);

        $state = $this->store->get('k');

        self::assertNotNull($state);
        self::assertSame(1, $state->attempts);
        self::assertSame($when->getTimestamp(), $state->lastAttemptAt->getTimestamp());
    }

    public function test_clear_removes_the_state(): void
    {
        $this->store->increment('k', new \DateTimeImmutable());

        $this->store->clear('k');

        self::assertNull($this->store->get('k'));
    }

    public function test_different_keys_are_tracked_independently(): void
    {
        $when = new \DateTimeImmutable();
        $this->store->increment('a', $when);
        $this->store->increment('b', $when);
        $this->store->increment('b', $when);

        self::assertSame(1, $this->store->get('a')->attempts);
        self::assertSame(2, $this->store->get('b')->attempts);
    }

    public function test_a_placeholder_row_left_by_an_interrupted_call_is_counted_correctly(): void
    {
        $this->db->query(
            'INSERT INTO `login_throttle` (`throttle_key`, `attempts`, `last_attempt_at`) VALUES (?, ?, ?)',
            ['k', 0, '2026-01-01 00:00:00'],
        );
        $when = new \DateTimeImmutable('2026-01-01T00:05:00+00:00');

        $state = $this->store->increment('k', $when);

        self::assertSame(1, $state->attempts);
        self::assertSame(1, $this->store->get('k')?->attempts);
    }

    public function test_prune_deletes_only_keys_whose_last_failure_is_before_the_cutoff(): void
    {
        $cutoff = new \DateTimeImmutable('2026-01-15T12:00:00+00:00');
        $this->store->increment('old', $cutoff->modify('-1 second'));
        $this->store->increment('at-cutoff', $cutoff);
        $this->store->increment('recent', $cutoff->modify('+1 hour'));
        $this->store->increment('renewed', $cutoff->modify('-2 days'));
        $this->store->increment('renewed', $cutoff->modify('+1 minute'));

        self::assertSame(1, $this->store->prune($cutoff->setTimezone(new \DateTimeZone('Asia/Tokyo'))));

        self::assertNull($this->store->get('old'));
        self::assertNotNull($this->store->get('at-cutoff'));
        self::assertNotNull($this->store->get('recent'));
        self::assertSame(2, $this->store->get('renewed')?->attempts);
        self::assertSame(0, $this->store->prune($cutoff));
    }
}
