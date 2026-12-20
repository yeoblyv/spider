<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Spider\Console\Command\MigrateRollbackCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Tests\Fixtures\Database\SqliteDatabase;

final class MigrateRollbackCommandTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/spider-migrate-rollback-' . bin2hex(random_bytes(6));
        mkdir($this->dir, 0755, true);
        file_put_contents($this->dir . '/2026_01_01_000000_first.php', $this->migration('first'));
        file_put_contents($this->dir . '/2026_01_02_000000_second.php', $this->migration('second'));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*.php') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    private function migration(string $table): string
    {
        return str_replace('{{table}}', $table, <<<'PHP'
<?php
return new class () implements \Spider\Database\Migration\MigrationInterface {
    public function up(\Spider\Database\DatabaseInterface $db): void { $db->query('CREATE TABLE {{table}} (id INTEGER PRIMARY KEY)'); }
    public function down(\Spider\Database\DatabaseInterface $db): void { $db->query('DROP TABLE {{table}}'); }
};
PHP);
    }

    /** @return array{Output, resource} */
    private function makeOutput(): array
    {
        $stdout = fopen('php://memory', 'r+');
        self::assertIsResource($stdout);

        return [new Output($stdout, fopen('php://memory', 'r+')), $stdout];
    }

    public function test_it_rolls_back_the_requested_number_of_versions(): void
    {
        $db = new SqliteDatabase();
        $registry = new MigrationRegistry();
        $registry->addPath($this->dir);
        $runner = new MigrationRunner($db, $registry);
        $runner->up();
        [$output, $stdout] = $this->makeOutput();

        self::assertSame(0, (new MigrateRollbackCommand($runner))->handle(new Input(['--step=2']), $output));
        rewind($stdout);
        self::assertStringContainsString('Rolled back: 2026_01_02_000000_second', stream_get_contents($stdout) ?: '');
    }

    public function test_invalid_step_prints_usage_and_fails(): void
    {
        $runner = new MigrationRunner(new SqliteDatabase(), new MigrationRegistry());
        $stderr = fopen('php://memory', 'r+');
        self::assertIsResource($stderr);
        $command = new MigrateRollbackCommand($runner);

        self::assertSame(1, $command->handle(new Input(['--step=0']), new Output(fopen('php://memory', 'r+'), $stderr)));
        rewind($stderr);
        self::assertSame('Usage: migrate:rollback [--step=N]' . PHP_EOL, stream_get_contents($stderr));
    }

    public function test_nothing_to_roll_back_is_successful(): void
    {
        $stdout = fopen('php://memory', 'r+');
        self::assertIsResource($stdout);
        $runner = new MigrationRunner(new SqliteDatabase(), new MigrationRegistry());

        self::assertSame(
            0,
            (new MigrateRollbackCommand($runner))->handle(new Input([]), new Output($stdout, fopen('php://memory', 'r+')))
        );
        rewind($stdout);
        self::assertSame('Nothing to roll back.' . PHP_EOL, stream_get_contents($stdout));
    }
}
