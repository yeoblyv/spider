<?php

declare(strict_types=1);

namespace Spider\Compliance\Retention;

/**
 * Defines a data retention policy for compliance purposes.
 *
 * GDPR requires that data is kept no longer than necessary. Classes implementing
 * this interface define the TTL (Time To Live) for specific data records.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 * @since 1.0.0
 */
interface RetentionPolicyInterface
{
    /**
     * Determines if a given record is past its retention period and should be purged.
     *
     * @param object|array<string, mixed> $record The data record being evaluated.
     * @return bool True if the data must be deleted.
     */
    public function isExpired(object|array $record): bool;

    /**
     * Returns the maximum time-to-live for this type of data, in seconds.
     *
     * @return int TTL in seconds.
     */
    public function getTtlSeconds(): int;
}
