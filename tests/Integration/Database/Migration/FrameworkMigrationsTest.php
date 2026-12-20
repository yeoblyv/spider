<?php

declare(strict_types=1);

namespace Tests\Integration\Database\Migration;

use PHPUnit\Framework\TestCase;
use Spider\Database\Migration\FrameworkMigrations;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Database\Migration\MigrationStatus;
use Tests\Fixtures\Database\TestDatabase;

final class FrameworkMigrationsTest extends TestCase
{
    private \Spider\Database\DatabaseInterface $db;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->db);
    }

    public function test_framework_paths_apply_and_remove_all_known_tables(): void
    {
        $paths = FrameworkMigrations::paths();
        self::assertCount(5, $paths);
        foreach ($paths as $path) {
            self::assertDirectoryExists($path);
        }

        $registry = new MigrationRegistry();
        foreach ($paths as $path) {
            $registry->addPath($path);
        }
        $runner = new MigrationRunner($this->db, $registry);

        self::assertCount(6, $runner->up());
        foreach (['tokens', 'login_throttle', 'rate_limits', 'queue_jobs', 'queue_dead_letters', 'consent_log', 'migrations'] as $table) {
            self::assertNotFalse($this->db->query("SELECT 1 FROM {$table} LIMIT 1"));
        }
        self::assertNotContains(MigrationStatus::Pending, $runner->status());

        self::assertCount(6, $runner->down(6));
        self::assertNotContains(MigrationStatus::Applied, $runner->status());
    }
}
