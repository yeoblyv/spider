<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Spider\Console\Command\MakeMigrationCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Path\PathProvider;
use Tests\Fixtures\Clock\FixedClock;

final class MakeMigrationCommandTest extends TestCase
{
    private string $privateDir;

    protected function setUp(): void
    {
        $this->privateDir = sys_get_temp_dir() . '/spider-make-migration-test-' . bin2hex(random_bytes(8));
        mkdir($this->privateDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $dir = $this->privateDir . '/' . MakeMigrationCommand::DIRECTORY;
        foreach (glob($dir . '/*.php') ?: [] as $file) {
            unlink($file);
        }
        @rmdir($dir);
        @rmdir($this->privateDir . '/App/Database');
        @rmdir($this->privateDir . '/App');
        @rmdir($this->privateDir);
    }

    private function paths(): PathProvider
    {
        $paths = new PathProvider();
        $paths->setBasePath('private', $this->privateDir);

        return $paths;
    }

    private function consoleOutput(): Output
    {
        return new Output(fopen('php://memory', 'r+'), fopen('php://memory', 'r+'));
    }

    public function test_it_generates_a_timestamped_migration_file(): void
    {
        $clock = new FixedClock(new \DateTimeImmutable('2026-01-15T12:00:00+00:00'));

        $exit = (new MakeMigrationCommand($this->paths(), $clock))->handle(new Input(['create_widgets_table']), $this->consoleOutput());

        $path = $this->privateDir . '/App/Database/Migrations/2026_01_15_120000_create_widgets_table.php';
        self::assertSame(0, $exit);
        self::assertFileExists($path);
        self::assertStringContainsString('implements MigrationInterface', file_get_contents($path));
    }

    public function test_missing_the_name_argument_fails(): void
    {
        $exit = (new MakeMigrationCommand($this->paths(), new FixedClock()))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(1, $exit);
    }
}
