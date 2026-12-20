<?php

declare(strict_types=1);

namespace Spider\Database\Migration;

/**
 * Coordinates migration runs that may share a database.
 *
 * @since 1.0.0
 */
interface MigrationLockInterface
{
    /**
     * Acquire the migration lock.
     *
     * @throws MigrationException If the lock cannot be acquired.
     */
    public function acquire(): void;

    /**
     * Release the migration lock.
     *
     * @throws MigrationException If releasing the lock fails.
     */
    public function release(): void;
}
