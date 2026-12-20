<?php

declare(strict_types=1);

namespace Tests\Integration\Database\Migration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationException;
use Spider\Database\Migration\MigrationLockInterface;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Database\Migration\MigrationStatus;
use Spider\Database\MySQL\Connection;
use Tests\Fixtures\Database\ImplicitCommitDatabase;
use Tests\Fixtures\Database\SqliteDatabase;
use Tests\Fixtures\Database\TestDatabase;

final class MigrationRunnerTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../../Fixtures/Database/migrations';

    /** @return iterable<string, array{string}> */
    public static function databaseProvider(): iterable
    {
        yield 'sqlite' => ['sqlite'];
        yield 'implicit-commit' => ['implicit-commit'];
        yield 'mysql' => ['mysql'];
    }

    #[DataProvider('databaseProvider')]
    public function test_status_reports_every_migration_pending_before_running_up(string $driver): void
    {
        $runner = $this->runner($driver);

        self::assertSame(
            [
                '2026_01_01_000000_create_widgets_table' => MigrationStatus::Pending,
                '2026_01_02_000000_add_price_to_widgets' => MigrationStatus::Pending,
            ],
            $runner->status()
        );
    }

    #[DataProvider('databaseProvider')]
    public function test_up_applies_every_pending_migration_in_order(string $driver): void
    {
        $db = $this->database($driver);
        $runner = $this->runnerWithDatabase($db);

        self::assertSame(
            [
                '2026_01_01_000000_create_widgets_table',
                '2026_01_02_000000_add_price_to_widgets',
            ],
            $runner->up()
        );
        self::assertSame(
            [
                '2026_01_01_000000_create_widgets_table' => MigrationStatus::Applied,
                '2026_01_02_000000_add_price_to_widgets' => MigrationStatus::Applied,
            ],
            $runner->status()
        );

        $db->query("INSERT INTO widgets (name, price) VALUES ('a', 5)");
        $row = $db->query('SELECT * FROM widgets')->fetch();
        self::assertSame('a', $row['name']);
        self::assertSame(5, (int)$row['price']);
    }

    #[DataProvider('databaseProvider')]
    public function test_up_returns_no_versions_after_a_successful_run(string $driver): void
    {
        $runner = $this->runner($driver);

        $runner->up();

        self::assertSame([], $runner->up());
    }

    #[DataProvider('databaseProvider')]
    public function test_down_rolls_back_only_the_most_recent_migration(string $driver): void
    {
        $db = $this->database($driver);
        $runner = $this->runnerWithDatabase($db);
        $runner->up();

        self::assertSame(['2026_01_02_000000_add_price_to_widgets'], $runner->down());
        self::assertSame(
            [
                '2026_01_01_000000_create_widgets_table' => MigrationStatus::Applied,
                '2026_01_02_000000_add_price_to_widgets' => MigrationStatus::Pending,
            ],
            $runner->status()
        );

        $db->query("INSERT INTO widgets (name) VALUES ('a')");
        $row = $db->query('SELECT * FROM widgets')->fetch();
        self::assertArrayNotHasKey('price', $row);
    }

    #[DataProvider('databaseProvider')]
    public function test_down_on_a_clean_database_is_a_no_op(string $driver): void
    {
        $runner = $this->runner($driver);

        self::assertSame([], $runner->down());
        self::assertSame(
            [
                '2026_01_01_000000_create_widgets_table' => MigrationStatus::Pending,
                '2026_01_02_000000_add_price_to_widgets' => MigrationStatus::Pending,
            ],
            $runner->status()
        );
    }

    #[DataProvider('databaseProvider')]
    public function test_a_failing_migration_reports_its_version_and_original_error(string $driver): void
    {
        $db = $this->database($driver);
        $dir = $this->temporaryDirectory('spider-failing-migration');
        $version = '2026_02_01_000000_fails';
        $file = $dir . DIRECTORY_SEPARATOR . $version . '.php';
        file_put_contents(
            $file,
            <<<'PHP'
<?php
return new class () implements \Spider\Database\Migration\MigrationInterface {
    public function up(\Spider\Database\DatabaseInterface $db): void
    {
        $db->query('CREATE TABLE partial_changes (id INTEGER PRIMARY KEY)');
        $db->query('SELECT * FROM this_table_does_not_exist');
    }

    public function down(\Spider\Database\DatabaseInterface $db): void
    {
        $db->query('DROP TABLE partial_changes');
    }
};
PHP
        );

        try {
            $registry = new MigrationRegistry();
            $registry->addPath($dir);
            $runner = new MigrationRunner($db, $registry);

            try {
                $runner->up();
                self::fail('Expected MigrationException');
            } catch (MigrationException $e) {
                self::assertSame($version, $e->version());
                self::assertStringContainsString($version, $e->getMessage());
                self::assertNotNull($e->getPrevious());
                // The MySQL driver deliberately hides driver text behind a
                // generic message; SQLite passes the driver message through.
                $expected = $db instanceof Connection ? 'SQL Execution Error.' : 'this_table_does_not_exist';
                self::assertStringContainsString($expected, $e->getPrevious()->getMessage());
            }

            self::assertSame([$version => MigrationStatus::Pending], $runner->status());
            // The table created before the failing statement is left behind.
            self::assertSame(0, (int) $db->query('SELECT COUNT(*) FROM partial_changes')->fetchColumn());
        } finally {
            unlink($file);
            rmdir($dir);
        }
    }

    #[DataProvider('databaseProvider')]
    public function test_down_with_steps_rolls_back_in_reverse_order(string $driver): void
    {
        $db = $this->database($driver);
        $runner = $this->runnerWithDatabase($db);
        $runner->up();

        self::assertSame(
            [
                '2026_01_02_000000_add_price_to_widgets',
                '2026_01_01_000000_create_widgets_table',
            ],
            $runner->down(2)
        );
        self::assertSame([], $runner->down());
    }

    #[DataProvider('databaseProvider')]
    public function test_rollback_breaks_applied_at_ties_by_version(string $driver): void
    {
        $db = $this->database($driver);
        $runner = $this->runnerWithDatabase($db);
        $runner->status();
        $db->query(
            'INSERT INTO migrations (version, applied_at) VALUES (?, ?), (?, ?)',
            [
                '2026_01_02_000000_add_price_to_widgets', '2026-01-01 00:00:00',
                '2026_01_01_000000_create_widgets_table', '2026-01-01 00:00:00',
            ]
        );
        $db->query('CREATE TABLE widgets (id INTEGER PRIMARY KEY, name TEXT NOT NULL, price INTEGER NOT NULL DEFAULT 0)');

        self::assertSame(['2026_01_02_000000_add_price_to_widgets'], $runner->down());
        self::assertSame(
            ['2026_01_01_000000_create_widgets_table' => MigrationStatus::Applied,
             '2026_01_02_000000_add_price_to_widgets' => MigrationStatus::Pending],
            $runner->status()
        );
    }

    #[DataProvider('databaseProvider')]
    public function test_nothing_runs_when_the_lock_is_held(string $driver): void
    {
        $db = $this->database($driver);
        $lock = new class () implements MigrationLockInterface {
            public function acquire(): void
            {
                throw MigrationException::locked();
            }
            public function release(): void
            {
                throw new \LogicException('A lock that was not acquired must not be released');
            }
        };
        $runner = $this->runnerWithDatabase($db, $lock);

        $this->expectException(MigrationException::class);
        $runner->up();
    }

    #[DataProvider('databaseProvider')]
    public function test_the_lock_is_released_after_a_failure(string $driver): void
    {
        $db = $this->database($driver);
        $released = 0;
        $lock = new class ($released) implements MigrationLockInterface {
            public function __construct(private int &$released)
            {
            }
            public function acquire(): void
            {
            }
            public function release(): void
            {
                $this->released++;
            }
        };
        $dir = $this->temporaryDirectory('spider-lock-failure');
        $file = $dir . DIRECTORY_SEPARATOR . '2026_02_01_000000_fails.php';
        file_put_contents($file, "<?php return new class () implements \\Spider\\Database\\Migration\\MigrationInterface { public function up(\\Spider\\Database\\DatabaseInterface \$db): void { throw new \\RuntimeException('boom'); } public function down(\\Spider\\Database\\DatabaseInterface \$db): void {} };\n");

        try {
            $registry = new MigrationRegistry();
            $registry->addPath($dir);
            $runner = new MigrationRunner($db, $registry, $lock);

            try {
                $runner->up();
                self::fail('Expected MigrationException');
            } catch (MigrationException) {
                self::assertSame(1, $released);
            }
        } finally {
            unlink($file);
            rmdir($dir);
        }
    }

    private function runner(string $driver): MigrationRunner
    {
        return $this->runnerWithDatabase($this->database($driver));
    }

    private function runnerWithDatabase(DatabaseInterface $db, ?MigrationLockInterface $lock = null): MigrationRunner
    {
        $registry = new MigrationRegistry();
        $registry->addPath(self::FIXTURES);
        return new MigrationRunner($db, $registry, $lock);
    }

    private function database(string $driver): DatabaseInterface
    {
        return match ($driver) {
            'sqlite' => new SqliteDatabase(),
            'implicit-commit' => new ImplicitCommitDatabase(),
            'mysql' => TestDatabase::mysqlConfigured()
                ? TestDatabase::create()
                : self::markTestSkipped('Set SPIDER_TEST_MYSQL_HOST to run the MySQL cases.'),
            default => throw new \InvalidArgumentException("Unknown database fixture: {$driver}"),
        };
    }

    private function temporaryDirectory(string $prefix): string
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $prefix . '-' . bin2hex(random_bytes(8));
        mkdir($dir);
        return $dir;
    }
}
