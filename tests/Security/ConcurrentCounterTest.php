<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Http\RateLimit\DatabaseRateLimiter;
use Spider\Security\Auth\Throttle\DatabaseThrottleStore;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Token\DatabaseTokenRepository;
use Spider\Security\Token\TokenKind;
use Spider\Security\Token\TokenReuseException;
use Spider\Security\Token\TokenService;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Database\InterleavingDatabase;
use Tests\Fixtures\Database\SqliteDatabase;
use Tests\Fixtures\Security\Auth\TestIdentity;

/**
 * Security counters must stay exact when another request writes between two
 * of our statements: a parallel first hit must not fail, a parallel hit must
 * not be lost, and a refresh token must not rotate twice. Each test injects
 * the other request's write at the most damaging point with
 * {@see InterleavingDatabase}. Real multi-process load is tested separately
 * against MySQL.
 */
final class ConcurrentCounterTest extends TestCase
{
    private const LIMIT = 10;
    private const WINDOW = 60;

    private SqliteDatabase $db;
    private FixedClock $clock;

    protected function setUp(): void
    {
        $this->db = new SqliteDatabase();
        $this->clock = new FixedClock(new \DateTimeImmutable('2026-01-15T12:00:00+00:00'));

        $registry = new MigrationRegistry();
        $root = dirname(__DIR__, 2) . '/Spider';
        $registry->addPath($root . '/Http/RateLimit/Migrations');
        $registry->addPath($root . '/Security/Auth/Throttle/Migrations');
        $registry->addPath($root . '/Security/Token/Migrations');
        (new MigrationRunner($this->db, $registry))->up();
    }

    public function test_rate_limiter_survives_a_parallel_first_hit(): void
    {
        $other = new DatabaseRateLimiter($this->db, $this->clock);
        $db = new InterleavingDatabase($this->db, '/^INSERT/i', static fn () => $other->hit('ip', self::LIMIT, self::WINDOW));

        $decision = (new DatabaseRateLimiter($db, $this->clock))->hit('ip', self::LIMIT, self::WINDOW);

        self::assertTrue($db->fired());
        self::assertSame(2, $this->storedHits('ip'));
        self::assertSame(self::LIMIT - 2, $decision->remaining);
    }

    public function test_rate_limiter_does_not_lose_a_parallel_hit(): void
    {
        $other = new DatabaseRateLimiter($this->db, $this->clock);
        $other->hit('ip', self::LIMIT, self::WINDOW);
        $db = new InterleavingDatabase($this->db, '/^UPDATE/i', static fn () => $other->hit('ip', self::LIMIT, self::WINDOW));

        (new DatabaseRateLimiter($db, $this->clock))->hit('ip', self::LIMIT, self::WINDOW);

        self::assertTrue($db->fired());
        self::assertSame(3, $this->storedHits('ip'));
    }

    public function test_rate_limiter_counts_a_parallel_hit_at_the_window_boundary(): void
    {
        $this->db->query(
            'INSERT INTO `rate_limits` (`limiter_key`, `hits`, `window_expires_at`) VALUES (?, ?, ?)',
            ['ip', self::LIMIT, '2026-01-15 11:59:00'],
        );
        $other = new DatabaseRateLimiter($this->db, $this->clock);
        $db = new InterleavingDatabase($this->db, '/^UPDATE/i', static fn () => $other->hit('ip', self::LIMIT, self::WINDOW));

        $decision = (new DatabaseRateLimiter($db, $this->clock))->hit('ip', self::LIMIT, self::WINDOW);

        self::assertTrue($db->fired());
        self::assertSame(2, $this->storedHits('ip'));
        self::assertTrue($decision->allowed);
    }

    public function test_throttle_store_survives_a_parallel_first_failure(): void
    {
        $when = $this->clock->now();
        $other = new DatabaseThrottleStore($this->db);
        $seen = [];
        $db = new InterleavingDatabase($this->db, '/^INSERT/i', static function () use ($other, $when, &$seen): void {
            $seen[] = $other->increment('login', $when)->attempts;
        });

        $seen[] = (new DatabaseThrottleStore($db))->increment('login', $when)->attempts;

        self::assertTrue($db->fired());
        self::assertSame(2, $this->storedAttempts('login'));
        self::assertSame([1, 2], $seen);
    }

    public function test_throttle_store_does_not_lose_a_parallel_failure(): void
    {
        $when = $this->clock->now();
        $other = new DatabaseThrottleStore($this->db);
        $other->increment('login', $when);
        $seen = [];
        $db = new InterleavingDatabase($this->db, '/^UPDATE/i', static function () use ($other, $when, &$seen): void {
            $seen[] = $other->increment('login', $when)->attempts;
        });

        $seen[] = (new DatabaseThrottleStore($db))->increment('login', $when)->attempts;

        self::assertTrue($db->fired());
        self::assertSame(3, $this->storedAttempts('login'));
        self::assertSame([2, 3], $seen);
    }

    public function test_a_refresh_token_cannot_be_rotated_twice_in_parallel(): void
    {
        $crypto = new Crypto(new KeyRing([1 => str_repeat('k', 32)], 1));
        $other = new TokenService(new DatabaseTokenRepository($this->db, $this->clock), $crypto, $this->clock);
        $issued = $other->issue(new TestIdentity('42'), kind: TokenKind::Refresh);

        $db = new InterleavingDatabase($this->db, '/^UPDATE/i', static fn () => $other->rotate($issued->plaintext));
        $service = new TokenService(new DatabaseTokenRepository($db, $this->clock), $crypto, $this->clock);

        try {
            $service->rotate($issued->plaintext);
            self::fail('A second rotation of the same refresh token must be treated as reuse.');
        } catch (TokenReuseException) {
            // expected
        }

        self::assertTrue($db->fired());
        self::assertSame(0, $this->liveTokens($issued->family), 'The losing rotation revokes the family, the winner\'s new pair included.');
    }

    public function test_a_replay_during_a_rotation_revokes_the_pair_that_rotation_issues(): void
    {
        $crypto = new Crypto(new KeyRing([1 => str_repeat('k', 32)], 1));
        $other = new TokenService(new DatabaseTokenRepository($this->db, $this->clock), $crypto, $this->clock);
        $login = $other->issuePair(new TestIdentity('42'));
        $replays = 0;
        $replay = static function () use ($other, $login, &$replays): void {
            try {
                $other->rotate($login->refresh->plaintext);
            } catch (TokenReuseException) {
                $replays++;
            }
        };

        // The other request presents the same refresh token while this
        // rotation is about to store its new pair.
        $db = new InterleavingDatabase($this->db, '/^INSERT/i', $replay);
        $service = new TokenService(new DatabaseTokenRepository($db, $this->clock), $crypto, $this->clock);
        try {
            $service->rotate($login->refresh->plaintext);
        } catch (TokenReuseException) {
            $replays++;
        }

        self::assertTrue($db->fired());
        self::assertSame(1, $replays, 'Exactly one of the two presentations is detected as reuse.');
        self::assertSame(0, $this->liveTokens($login->family()), 'No token of the family survives the detected reuse.');
    }

    private function storedHits(string $key): int
    {
        return (int) $this->scalar('SELECT `hits` FROM `rate_limits` WHERE `limiter_key` = ?', [$key]);
    }

    private function storedAttempts(string $key): int
    {
        return (int) $this->scalar('SELECT `attempts` FROM `login_throttle` WHERE `throttle_key` = ?', [$key]);
    }

    private function liveTokens(string $family): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM `tokens` WHERE `family` = ? AND `revoked_at` IS NULL', [$family]);
    }

    /** @param list<string> $params */
    private function scalar(string $sql, array $params): mixed
    {
        return $this->db->query($sql, $params)->fetchColumn();
    }
}
