<?php

declare(strict_types=1);

namespace Tests\Integration\Console;

use PHPUnit\Framework\TestCase;
use Spider\Clock\SystemClock;
use Spider\Console\Command\MakeMigrationCommand;
use Spider\Console\Command\MigrateCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Database\Migration\MigrationStatus;
use Spider\Path\PathProvider;
use Tests\Fixtures\Database\SqliteDatabase;

final class MakeMigrationThenMigrateTest extends TestCase
{
    public function test_make_migration_output_is_discovered_and_applied(): void
    {
        $private = sys_get_temp_dir() . '/spider-make-then-migrate-' . bin2hex(random_bytes(6));
        mkdir($private, 0755, true);
        $paths = new PathProvider();
        $paths->setBasePath('private', $private);
        $output = new Output(fopen('php://memory', 'r+'), fopen('php://memory', 'r+'));

        try {
            self::assertSame(0, (new MakeMigrationCommand($paths, new SystemClock()))->handle(new Input(['create_notes_table']), $output));
            $registry = new MigrationRegistry();
            $registry->addPath($private . '/' . MakeMigrationCommand::DIRECTORY);
            $runner = new MigrationRunner(new SqliteDatabase(), $registry);
            self::assertSame(0, (new MigrateCommand($runner))->handle(new Input([]), $output));
            $files = glob($private . '/' . MakeMigrationCommand::DIRECTORY . '/*.php') ?: [];
            self::assertCount(1, $files);
            $version = basename($files[0], '.php');
            self::assertSame(
                MigrationStatus::Applied,
                $runner->status()[$version]
            );
        } finally {
            foreach (glob($private . '/' . MakeMigrationCommand::DIRECTORY . '/*.php') ?: [] as $file) {
                unlink($file);
            }
            @rmdir($private . '/' . MakeMigrationCommand::DIRECTORY);
            @rmdir($private . '/App/Database');
            @rmdir($private . '/App');
            rmdir($private);
        }
    }
}
