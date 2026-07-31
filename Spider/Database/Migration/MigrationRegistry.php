<?php

declare(strict_types=1);

namespace Spider\Database\Migration;

/**
 * Discovers migration files across registered paths. A plugin registers its
 * own migrations directory via {@see addPath()} (see docs/plugin-architecture.md §2.7).
 *
 * Each `*.php` file under a registered path is `require`d and must return a
 * {@see MigrationInterface} instance — typically an anonymous class — with
 * the filename (without extension) used as its version identifier. A
 * timestamp-prefixed filename (e.g. `2026_07_31_120000_create_articles_table.php`)
 * keeps versions in chronological, lexicographically-sortable order.
 */
final class MigrationRegistry
{
    /** @var string[] */
    private array $paths = [];

    public function addPath(string $path): void
    {
        $this->paths[] = rtrim($path, '/\\');
    }

    /**
     * Every discovered migration, keyed by version and sorted ascending —
     * the order they apply in.
     *
     * @return array<string, MigrationInterface>
     * @throws \RuntimeException On a duplicate version or a file that does not return a MigrationInterface.
     */
    public function all(): array
    {
        $migrations = [];

        foreach ($this->paths as $path) {
            foreach (glob($path . DIRECTORY_SEPARATOR . '*.php') ?: [] as $file) {
                $version = basename($file, '.php');
                if (isset($migrations[$version])) {
                    throw new \RuntimeException("Duplicate migration version: \"{$version}\"");
                }

                $migration = require $file;
                if (!$migration instanceof MigrationInterface) {
                    throw new \RuntimeException("Migration file must return a MigrationInterface instance: \"{$file}\"");
                }
                $migrations[$version] = $migration;
            }
        }

        ksort($migrations);
        return $migrations;
    }
}
