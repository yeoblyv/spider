<?php

declare(strict_types=1);

namespace Spider\Database\Migration;

/**
 * No-op migration lock for databases without advisory locking support.
 *
 * @since 1.0.0
 */
final class NullMigrationLock implements MigrationLockInterface
{
    /**
     * Acquire the no-op lock.
     */
    public function acquire(): void
    {
    }

    /**
     * Release the no-op lock.
     */
    public function release(): void
    {
    }
}
