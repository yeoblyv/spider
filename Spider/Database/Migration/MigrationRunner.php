<?php

declare(strict_types=1);

namespace Spider\Database\Migration;

use Spider\Database\DatabaseInterface;
use Spider\Database\Identifier;

/**
 * Applies and rolls back migrations, tracking applied versions in a
 * `migrations` table so a re-run only touches pending ones.
 *
 * Migrations are not transactional. MySQL DDL commits implicitly, so a failed
 * migration stays Pending and statements before the failure may already be
 * committed. A migration that needs atomic data changes must open its own
 * transaction. The runner is intended for CLI processes and serializes runs
 * with its configured migration lock.
 */
final class MigrationRunner
{
    private const TABLE = 'migrations';

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly MigrationRegistry $registry,
        ?MigrationLockInterface $lock = null,
    ) {
        $this->lock = $lock ?? new NullMigrationLock();
    }

    private readonly MigrationLockInterface $lock;

    /**
     * Apply every pending migration in version order.
     *
     * @return list<string> Versions applied by this call.
     * @throws MigrationException If a migration fails or the lock is unavailable.
     */
    public function up(): array
    {
        return $this->withLock(function (): array {
            $this->ensureTrackingTable();
            $applied = $this->appliedVersions();
            $versions = [];

            foreach ($this->registry->all() as $version => $migration) {
                if (isset($applied[$version])) {
                    continue;
                }

                try {
                    $migration->up($this->db);
                } catch (\Throwable $e) {
                    throw MigrationException::failed($version, 'up', $e);
                }

                $this->db->query('INSERT INTO ' . self::TABLE . ' (version) VALUES (?)', [$version]);
                $versions[] = $version;
            }

            return $versions;
        });
    }

    /**
     * Roll back the most recently applied migrations.
     *
     * @param int $steps Number of migrations to roll back.
     * @return list<string> Versions rolled back by this call.
     * @throws MigrationException If a migration fails or the lock is unavailable.
     * @throws \InvalidArgumentException If $steps is less than one.
     */
    public function down(int $steps = 1): array
    {
        if ($steps < 1) {
            throw new \InvalidArgumentException('Migration rollback steps must be at least 1.');
        }

        return $this->withLock(function () use ($steps): array {
            $this->ensureTrackingTable();
            $rolledBack = [];

            for ($step = 0; $step < $steps; $step++) {
                $applied = $this->appliedVersions();
                if ($applied === []) {
                    break;
                }

                $version = array_key_last($applied);
                $migration = $this->registry->all()[$version] ?? null;
                if ($migration === null) {
                    throw MigrationException::missingFile($version);
                }

                try {
                    $migration->down($this->db);
                } catch (\Throwable $e) {
                    throw MigrationException::failed($version, 'down', $e);
                }

                $this->db->query('DELETE FROM ' . self::TABLE . ' WHERE version = ?', [$version]);
                $rolledBack[] = $version;
            }

            return $rolledBack;
        });
    }

    /**
     * Report the status of every discovered migration.
     *
     * @return array<string, MigrationStatus> Every discovered migration's version mapped to its status.
     * @throws MigrationException If the lock is unavailable.
     */
    public function status(): array
    {
        return $this->withLock(function (): array {
            $this->ensureTrackingTable();
            $applied = $this->appliedVersions();

            $status = [];
            foreach (array_keys($this->registry->all()) as $version) {
                $status[$version] = isset($applied[$version]) ? MigrationStatus::Applied : MigrationStatus::Pending;
            }
            return $status;
        });
    }

    private function ensureTrackingTable(): void
    {
        $this->db->query(
            'CREATE TABLE IF NOT EXISTS ' . Identifier::quote(self::TABLE) . ' ('
            . 'version VARCHAR(255) NOT NULL PRIMARY KEY, '
            . 'applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP'
            . ')'
        );
    }

    /** @return array<string, true> Applied versions, in application order. */
    private function appliedVersions(): array
    {
        $rows = $this->db->query(
            'SELECT version FROM ' . self::TABLE . ' ORDER BY applied_at ASC, version ASC'
        )->fetchAll();

        $applied = [];
        foreach ($rows as $row) {
            $applied[$row['version']] = true;
        }
        return $applied;
    }

    /**
     * Run an operation while holding the migration lock.
     *
     * @template T
     * @param callable(): T $operation
     * @return T
     * @throws MigrationException If the lock cannot be acquired.
     */
    private function withLock(callable $operation): mixed
    {
        $this->lock->acquire();
        $operationException = null;

        try {
            return $operation();
        } catch (\Throwable $e) {
            $operationException = $e;
            throw $e;
        } finally {
            try {
                $this->lock->release();
            } catch (\Throwable $e) {
                if ($operationException === null) {
                    throw $e;
                }
            }
        }
    }
}
