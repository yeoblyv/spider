<?php

declare(strict_types=1);

namespace Tests\Integration\Http\RateLimit;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Http\RateLimit\DatabaseRateLimiter;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Database\TestDatabase;

final class DatabaseRateLimiterTest extends TestCase
{
    private DatabaseInterface $db;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();

        $registry = new MigrationRegistry();
        $registry->addPath(__DIR__ . '/../../../../Spider/Http/RateLimit/Migrations');
        (new MigrationRunner($this->db, $registry))->up();
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->db);
    }

    private function limiter(?\DateTimeImmutable $now = null): DatabaseRateLimiter
    {
        return new DatabaseRateLimiter($this->db, new FixedClock($now));
    }

    public function test_the_first_hit_is_allowed(): void
    {
        $decision = $this->limiter()->hit('k', limit: 5, windowSeconds: 60);

        self::assertTrue($decision->allowed);
        self::assertSame(4, $decision->remaining);
    }

    public function test_hits_beyond_the_limit_are_denied(): void
    {
        $limiter = $this->limiter();
        for ($i = 0; $i < 3; $i++) {
            $limiter->hit('k', limit: 3, windowSeconds: 60);
        }

        $decision = $limiter->hit('k', limit: 3, windowSeconds: 60);

        self::assertFalse($decision->allowed);
        self::assertSame(0, $decision->remaining);
    }

    public function test_the_window_resets_after_it_expires(): void
    {
        $start = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $atStart = $this->limiter($start);
        for ($i = 0; $i < 3; $i++) {
            $atStart->hit('k', limit: 3, windowSeconds: 60);
        }
        self::assertFalse($atStart->hit('k', limit: 3, windowSeconds: 60)->allowed);

        $afterWindow = $this->limiter($start->modify('+61 seconds'));
        self::assertTrue($afterWindow->hit('k', limit: 3, windowSeconds: 60)->allowed);
    }

    public function test_different_keys_are_limited_independently(): void
    {
        $limiter = $this->limiter();

        self::assertTrue($limiter->hit('a', limit: 1, windowSeconds: 60)->allowed);
        self::assertTrue($limiter->hit('b', limit: 1, windowSeconds: 60)->allowed);
    }

    public function test_retry_after_reflects_the_remaining_window_time(): void
    {
        $start = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $limiter = $this->limiter($start);
        $limiter->hit('k', limit: 1, windowSeconds: 60);

        $laterLimiter = $this->limiter($start->modify('+10 seconds'));
        $decision = $laterLimiter->hit('k', limit: 1, windowSeconds: 60);

        self::assertFalse($decision->allowed);
        self::assertSame(50, $decision->retryAfterSeconds);
    }

    public function test_a_placeholder_row_left_by_an_interrupted_call_is_counted_correctly(): void
    {
        $this->db->query(
            'INSERT INTO `rate_limits` (`limiter_key`, `hits`, `window_expires_at`) VALUES (?, ?, ?)',
            ['k', 0, '2026-01-15 12:00:00'],
        );

        $decision = $this->limiter()->hit('k', limit: 5, windowSeconds: 60);

        self::assertTrue($decision->allowed);
        self::assertSame(4, $decision->remaining);
        self::assertSame(60, $decision->retryAfterSeconds);
    }

    public function test_a_window_shorter_than_one_second_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->limiter()->hit('k', limit: 5, windowSeconds: 0);
    }

    public function test_prune_deletes_only_windows_that_ended_before_the_cutoff(): void
    {
        $start = new \DateTimeImmutable('2026-01-15T12:00:00+00:00');
        $this->limiter($start)->hit('ended', limit: 5, windowSeconds: 60);
        $this->limiter($start)->hit('ends-at-cutoff', limit: 5, windowSeconds: 120);
        $this->limiter($start)->hit('open', limit: 5, windowSeconds: 3600);

        $cutoff = $start->modify('+120 seconds');
        self::assertSame(1, $this->limiter($cutoff)->prune($cutoff->setTimezone(new \DateTimeZone('America/Adak'))));

        $rows = $this->db->query('SELECT limiter_key FROM rate_limits ORDER BY limiter_key')->fetchAll();
        self::assertSame(['ends-at-cutoff', 'open'], array_column($rows, 'limiter_key'));

        // A pruned key starts a fresh window.
        self::assertSame(4, $this->limiter($cutoff)->hit('ended', limit: 5, windowSeconds: 60)->remaining);
    }
}
