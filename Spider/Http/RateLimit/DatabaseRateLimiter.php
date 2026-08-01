<?php

declare(strict_types=1);

namespace Spider\Http\RateLimit;

use Psr\Clock\ClockInterface;
use Spider\Database\DatabaseInterface;
use Spider\Database\Query;

/**
 * Fixed-window counter, database-backed rather than in-process: PHP-FPM's
 * shared-nothing execution model (ADR-0001) means per-worker memory would
 * not persist between requests and could not limit anything on its own —
 * the same reasoning behind {@see \Spider\Security\Auth\Throttle\DatabaseThrottleStore}.
 * See Migrations/ for the `rate_limits` table this expects.
 */
final class DatabaseRateLimiter implements RateLimiterInterface
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly ClockInterface $clock,
        private readonly string $table = 'rate_limits',
    ) {
    }

    public function hit(string $key, int $limit, int $windowSeconds): Decision
    {
        return $this->db->transaction(function () use ($key, $limit, $windowSeconds) {
            $now = $this->clock->now();
            $row = $this->query()->where('limiter_key', $key)->first();

            if ($row === null || $this->parse((string)$row['window_expires_at']) <= $now) {
                $hits = 1;
                $expiresAt = $now->modify("+{$windowSeconds} seconds");
                $columns = ['hits' => $hits, 'window_expires_at' => $this->format($expiresAt)];

                if ($row === null) {
                    $this->query()->insert(['limiter_key' => $key, ...$columns]);
                } else {
                    $this->query()->where('limiter_key', $key)->update($columns);
                }

                return new Decision($hits <= $limit, max(0, $limit - $hits), $windowSeconds);
            }

            $hits = (int)$row['hits'] + 1;
            $this->query()->where('limiter_key', $key)->update(['hits' => $hits]);

            $retryAfter = max(0, $this->parse((string)$row['window_expires_at'])->getTimestamp() - $now->getTimestamp());

            return new Decision($hits <= $limit, max(0, $limit - $hits), $retryAfter);
        });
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
