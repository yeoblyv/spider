<?php

declare(strict_types=1);

namespace Spider\Database\Migration;

use Spider\Database\DatabaseInterface;
use Spider\Database\Identifier;

/**
 * Applies and rolls back migrations, tracking applied versions in a
 * `migrations` table so a re-run only touches pending ones.
 */
final class MigrationRunner
{
    private const TABLE = 'migrations';

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly MigrationRegistry $registry,
    ) {
    }

    /** Apply every pending migration, in version order, one transaction per migration. */
    public function up(): void
    {
        $this->ensureTrackingTable();
        $applied = $this->appliedVersions();

        foreach ($this->registry->all() as $version => $migration) {
            if (isset($applied[$version])) {
                continue;
            }

            $this->db->transaction(function () use ($version, $migration) {
                $migration->up($this->db);
                $this->db->query('INSERT INTO ' . self::TABLE . ' (version) VALUES (?)', [$version]);
            });
        }
    }

    /** Roll back only the most recently applied migration. */
    public function down(): void
    {
        $this->ensureTrackingTable();
        $applied = $this->appliedVersions();
        if ($applied === []) {
            return;
        }

        $version = array_key_last($applied);
        $migration = $this->registry->all()[$version] ?? null;
        if ($migration === null) {
            throw new \RuntimeException("Cannot roll back an applied migration no longer present on disk: \"{$version}\"");
        }

        $this->db->transaction(function () use ($version, $migration) {
            $migration->down($this->db);
            $this->db->query('DELETE FROM ' . self::TABLE . ' WHERE version = ?', [$version]);
        });
    }

    /** @return array<string, MigrationStatus> Every discovered migration's version mapped to its status. */
    public function status(): array
    {
        $this->ensureTrackingTable();
        $applied = $this->appliedVersions();

        $status = [];
        foreach (array_keys($this->registry->all()) as $version) {
            $status[$version] = isset($applied[$version]) ? MigrationStatus::Applied : MigrationStatus::Pending;
        }
        return $status;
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
        $rows = $this->db->query('SELECT version FROM ' . self::TABLE . ' ORDER BY applied_at ASC')->fetchAll();

        $applied = [];
        foreach ($rows as $row) {
            $applied[$row['version']] = true;
        }
        return $applied;
    }
}
