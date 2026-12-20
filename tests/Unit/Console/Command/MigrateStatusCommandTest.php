<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Spider\Console\Command\MigrateStatusCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Tests\Fixtures\Database\FailingDatabase;
use Tests\Fixtures\Database\SqliteDatabase;

final class MigrateStatusCommandTest extends TestCase
{
    public function test_it_prints_applied_and_pending_versions(): void
    {
        $dir = sys_get_temp_dir() . '/spider-migrate-status-' . bin2hex(random_bytes(6));
        mkdir($dir, 0755, true);
        file_put_contents($dir . '/2026_01_01_000000_status.php', <<<'PHP'
<?php
return new class () implements \Spider\Database\Migration\MigrationInterface {
    public function up(\Spider\Database\DatabaseInterface $db): void {}
    public function down(\Spider\Database\DatabaseInterface $db): void {}
};
PHP);
        $registry = new MigrationRegistry();
        $registry->addPath($dir);
        $runner = new MigrationRunner(new SqliteDatabase(), $registry);
        $runner->up();
        file_put_contents($dir . '/2026_01_02_000000_pending.php', <<<'PHP'
<?php
return new class () implements \Spider\Database\Migration\MigrationInterface {
    public function up(\Spider\Database\DatabaseInterface $db): void {}
    public function down(\Spider\Database\DatabaseInterface $db): void {}
};
PHP);
        $stdout = fopen('php://memory', 'r+');
        self::assertIsResource($stdout);

        try {
            self::assertSame(0, (new MigrateStatusCommand($runner))->handle(new Input([]), new Output($stdout, fopen('php://memory', 'r+'))));
            rewind($stdout);
            $contents = stream_get_contents($stdout) ?: '';
            self::assertStringContainsString('Applied  2026_01_01_000000_status', $contents);
            self::assertStringContainsString('Pending  2026_01_02_000000_pending', $contents);
        } finally {
            unlink($dir . '/2026_01_01_000000_status.php');
            unlink($dir . '/2026_01_02_000000_pending.php');
            rmdir($dir);
        }
    }

    public function test_a_database_failure_returns_one_line(): void
    {
        $stderr = fopen('php://memory', 'r+');
        self::assertIsResource($stderr);

        self::assertSame(
            1,
            (new MigrateStatusCommand(new MigrationRunner(new FailingDatabase(), new MigrationRegistry())))->handle(
                new Input([]),
                new Output(fopen('php://memory', 'r+'), $stderr)
            )
        );
        rewind($stderr);
        self::assertSame('Database query failed.' . PHP_EOL, stream_get_contents($stderr));
    }
}
