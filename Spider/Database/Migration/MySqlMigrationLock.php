<?php

declare(strict_types=1);

namespace Spider\Database\Migration;

use Spider\Database\DatabaseInterface;

/**
 * Session-scoped MySQL advisory lock for the migration runner.
 *
 * The lock is held by the database session and released explicitly or when
 * the session terminates. The runner is intended for CLI processes, where a
 * failed process therefore releases the lock with its connection.
 *
 * @since 1.0.0
 */
final class MySqlMigrationLock implements MigrationLockInterface
{
    /**
     * Create a MySQL migration lock.
     *
     * @since 1.0.0
     */
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly int $timeoutSeconds = 10,
    ) {
    }

    /**
     * Acquire the database-wide migration lock for this schema.
     *
     * @throws MigrationException If the lock is held or unavailable.
     */
    public function acquire(): void
    {
        $row = $this->db->query(
            "SELECT GET_LOCK(CONCAT('spider_migrations:', SUBSTRING(SHA2(DATABASE(), 256), 1, 40)), ?) AS acquired",
            [$this->timeoutSeconds],
        )->fetch();
        $value = $row['acquired'] ?? null;

        if ($value === null) {
            throw MigrationException::lockUnavailable();
        }
        if ((int)$value !== 1) {
            throw MigrationException::locked();
        }
    }

    /**
     * Release the database-wide migration lock for this schema.
     *
     * @throws MigrationException If the database cannot release the lock.
     */
    public function release(): void
    {
        $this->db->query(
            "SELECT RELEASE_LOCK(CONCAT('spider_migrations:', SUBSTRING(SHA2(DATABASE(), 256), 1, 40))) AS released"
        );
    }
}
