<?php

declare(strict_types=1);

namespace Spider\Http\RateLimit;

use Psr\Clock\ClockInterface;
use Spider\Database\DatabaseInterface;
use Spider\Database\Identifier;
use Spider\Database\Query;

/**
 * Fixed-window counter, database-backed rather than in-process: PHP-FPM's
 * shared-nothing execution model (ADR-0001) means per-worker memory would
 * not persist between requests and could not limit anything on its own;
 * the same reasoning applies to {@see \Spider\Security\Auth\Throttle\DatabaseThrottleStore}.
 * See Migrations/ for the `rate_limits` table this expects.
 *
 * Counts are exact under concurrent requests: the counter is changed by a
 * single UPDATE in the database, never by writing back a value computed in
 * PHP. hit() must not run inside a caller's transaction, because the row for a
 * new key is created by an INSERT that has to commit on its own.
 *
 * @since 1.0.0
 */
final class DatabaseRateLimiter implements RateLimiterInterface
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';
    private const MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly ClockInterface $clock,
        private readonly string $table = 'rate_limits',
    ) {
    }

    /**
     * @throws \InvalidArgumentException When $windowSeconds is shorter than one second.
     * @throws \RuntimeException         When the hit cannot be recorded.
     */
    public function hit(string $key, int $limit, int $windowSeconds): Decision
    {
        if ($windowSeconds < 1) {
            throw new \InvalidArgumentException('The rate limit window must be at least one second.');
        }

        $now = $this->clock->now();
        $nowValue = $this->format($now);
        $expiresValue = $this->format($now->modify("+{$windowSeconds} seconds"));

        // The hits assignment comes first: MySQL evaluates SET assignments
        // left to right and lets later ones see new values, SQLite does not.
        // In this order both read the old window_expires_at.
        $sql = sprintf(
            'UPDATE %1$s SET %2$s = CASE WHEN %3$s <= ? THEN 1 ELSE %2$s + 1 END, '
            . '%3$s = CASE WHEN %3$s <= ? THEN ? ELSE %3$s END WHERE %4$s = ?',
            Identifier::quote($this->table),
            Identifier::quote('hits'),
            Identifier::quote('window_expires_at'),
            Identifier::quote('limiter_key'),
        );

        $failure = null;
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            /** @var array<string, mixed>|null $row */
            $row = $this->db->transaction(function () use ($sql, $key, $nowValue, $expiresValue): ?array {
                $changed = $this->db->query($sql, [$nowValue, $nowValue, $expiresValue, $key])->rowCount();

                return $changed === 1 ? $this->query()->where('limiter_key', $key)->first() : null;
            });

            if ($row !== null) {
                $hits = (int)$row['hits'];
                $retryAfter = max(0, $this->parse((string)$row['window_expires_at'])->getTimestamp() - $now->getTimestamp());

                return new Decision($hits <= $limit, max(0, $limit - $hits), $retryAfter);
            }

            // No row yet. Create an expired placeholder outside any
            // transaction, so a parallel request creating the same row cannot
            // deadlock with us, then let the UPDATE count the hit. A failed
            // INSERT means another request created it first.
            try {
                $this->query()->insert(['limiter_key' => $key, 'hits' => 0, 'window_expires_at' => $nowValue]);
            } catch (\RuntimeException $e) {
                $failure = $e;
            }
        }

        throw new \RuntimeException('Could not record the rate limit hit.', 0, $failure);
    }

    public function prune(\DateTimeImmutable $before): int
    {
        return $this->query()->where('window_expires_at', '<', $this->format($before))->delete();
    }

    private function query(): Query
    {
        return (new Query($this->db))->table($this->table);
    }

    private function format(\DateTimeImmutable $dt): string
    {
        return $dt->setTimezone(new \DateTimeZone('UTC'))->format(self::DATE_FORMAT);
    }

    private function parse(string $value): \DateTimeImmutable
    {
        return new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
    }
}
