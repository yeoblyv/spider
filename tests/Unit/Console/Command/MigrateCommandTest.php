<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Spider\Console\Command\MigrateCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Database\Migration\MigrationException;
use Spider\Database\Migration\MigrationLockInterface;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Tests\Fixtures\Database\FailingDatabase;
use Tests\Fixtures\Database\SqliteDatabase;

final class MigrateCommandTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/spider-migrate-command-' . bin2hex(random_bytes(6));
        mkdir($this->dir, 0755, true);
        file_put_contents($this->dir . '/2026_01_01_000000_create_widgets.php', <<<'PHP'
<?php
return new class () implements \Spider\Database\Migration\MigrationInterface {
    public function up(\Spider\Database\DatabaseInterface $db): void { $db->query('CREATE TABLE widgets (id INTEGER PRIMARY KEY)'); }
    public function down(\Spider\Database\DatabaseInterface $db): void { $db->query('DROP TABLE widgets'); }
};
PHP);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*.php') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /** @return array{Output, resource, resource} */
    private function makeOutput(): array
    {
        $stdout = fopen('php://memory', 'r+');
        $stderr = fopen('php://memory', 'r+');
        self::assertIsResource($stdout);
        self::assertIsResource($stderr);

        return [new Output($stdout, $stderr), $stdout, $stderr];
    }

    /** @param resource $stream */
    private function contents($stream): string
    {
        rewind($stream);

        return stream_get_contents($stream) ?: '';
    }

    private function runner(?MigrationLockInterface $lock = null): MigrationRunner
    {
        $registry = new MigrationRegistry();
        $registry->addPath($this->dir);

        return new MigrationRunner(new SqliteDatabase(), $registry, $lock);
    }

    public function test_it_applies_pending_migrations_and_is_idempotent(): void
    {
        $runner = $this->runner();
        [$output, $stdout] = $this->makeOutput();
        $command = new MigrateCommand($runner);

        self::assertSame(0, $command->handle(new Input([]), $output));
        self::assertStringContainsString('Applied: 2026_01_01_000000_create_widgets', $this->contents($stdout));

        [$output, $stdout] = $this->makeOutput();
        self::assertSame(0, $command->handle(new Input([]), $output));
        self::assertSame('Nothing to migrate.' . PHP_EOL, $this->contents($stdout));
    }

    public function test_a_migration_lock_failure_is_reported_without_a_trace(): void
    {
        $lock = new class () implements MigrationLockInterface {
            public function acquire(): void
            {
                throw MigrationException::locked();
            }
            public function release(): void
            {
                throw new \LogicException('not acquired');
            }
        };
        [$output, , $stderr] = $this->makeOutput();

        self::assertSame(1, (new MigrateCommand($this->runner($lock)))->handle(new Input([]), $output));
        self::assertStringContainsString('Another migration run holds the migration lock.', $this->contents($stderr));
        self::assertStringNotContainsString('Stack trace', $this->contents($stderr));
    }

    public function test_a_failed_migration_reports_its_version_without_a_trace(): void
    {
        file_put_contents($this->dir . '/2026_01_02_000000_broken.php', <<<'PHP'
<?php
return new class () implements \Spider\Database\Migration\MigrationInterface {
    public function up(\Spider\Database\DatabaseInterface $db): void { throw new \RuntimeException('boom'); }
    public function down(\Spider\Database\DatabaseInterface $db): void {}
};
PHP);
        [$output, , $stderr] = $this->makeOutput();

        self::assertSame(1, (new MigrateCommand($this->runner()))->handle(new Input([]), $output));
        $contents = $this->contents($stderr);
        self::assertStringContainsString('2026_01_02_000000_broken', $contents);
        self::assertStringNotContainsString('Stack trace', $contents);
    }

    public function test_a_database_failure_is_one_line(): void
    {
        [$output, , $stderr] = $this->makeOutput();

        self::assertSame(
            1,
            (new MigrateCommand(new MigrationRunner(new FailingDatabase(), new MigrationRegistry())))->handle(new Input([]), $output)
        );
        self::assertSame('Database query failed.' . PHP_EOL, $this->contents($stderr));
    }

    public function test_an_error_while_loading_a_migration_is_one_line(): void
    {
        $file = $this->dir . DIRECTORY_SEPARATOR . '2026_01_02_000000_unreadable.php';
        file_put_contents($file, '<?php throw new \\Error("broken migration file");');
        [$output, , $stderr] = $this->makeOutput();

        self::assertSame(1, (new MigrateCommand($this->runner()))->handle(new Input([]), $output));
        $contents = $this->contents($stderr);
        self::assertStringContainsString('Error: broken migration file', $contents);
        $resolved = realpath($file);
        self::assertNotFalse($resolved);
        self::assertStringContainsString($resolved, $contents);
        self::assertStringNotContainsString('Stack trace', $contents);
    }
}
