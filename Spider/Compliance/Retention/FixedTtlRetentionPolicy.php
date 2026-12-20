<?php

declare(strict_types=1);

namespace Spider\Compliance\Retention;

use Psr\Clock\ClockInterface;

/**
 * A {@see RetentionPolicyInterface} with a single fixed TTL, reading each
 * record's own recorded-at timestamp via a caller-supplied accessor — the
 * generic case covering most retention rules (e.g. "delete audit log
 * entries after 90 days"). A record-type-specific rule (variable TTL by
 * category, legal-hold exceptions) implements the interface directly instead.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class FixedTtlRetentionPolicy implements RetentionPolicyInterface
{
    private readonly \Closure $recordedAt;

    /** @param callable(object|array<string, mixed>):\DateTimeImmutable $recordedAt Reads the record's creation/recording timestamp. */
    public function __construct(
        private readonly ClockInterface $clock,
        private readonly int $ttlSeconds,
        callable $recordedAt,
    ) {
        $this->recordedAt = \Closure::fromCallable($recordedAt);
    }

    public function isExpired(object|array $record): bool
    {
        $recordedAt = ($this->recordedAt)($record);

        return $this->clock->now()->getTimestamp() - $recordedAt->getTimestamp() >= $this->ttlSeconds;
    }

    public function getTtlSeconds(): int
    {
        return $this->ttlSeconds;
    }
}
