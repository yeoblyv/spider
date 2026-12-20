<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Spider\Console\Command\DbSeedCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Database\Seeding\SeederInterface;
use Spider\Database\Seeding\SeederRegistry;
use Spider\Database\Seeding\SeederRunner;
use Tests\Fixtures\Database\FailingDatabase;
use Tests\Fixtures\Database\SqliteDatabase;

final class DbSeedCommandTest extends TestCase
{
    public function test_it_reports_the_number_of_seeders_run(): void
    {
        $registry = new SeederRegistry();
        $registry->add(new class () implements SeederInterface {
            public function run(\Spider\Database\DatabaseInterface $db): void
            {
            }
        });
        $stdout = fopen('php://memory', 'r+');
        self::assertIsResource($stdout);

        $exit = (new DbSeedCommand(new SeederRunner(new SqliteDatabase(), $registry)))->handle(new Input([]), new Output($stdout, fopen('php://memory', 'r+')));

        self::assertSame(0, $exit);
        rewind($stdout);
        self::assertSame('Seeded 1 seeder(s).' . PHP_EOL, stream_get_contents($stdout));
    }

    public function test_a_failing_seeder_returns_one_without_a_trace(): void
    {
        $registry = new SeederRegistry();
        $registry->add(new class () implements SeederInterface {
            public function run(\Spider\Database\DatabaseInterface $db): void
            {
                $db->query('SELECT 1');
            }
        });
        $stderr = fopen('php://memory', 'r+');
        self::assertIsResource($stderr);

        $exit = (new DbSeedCommand(new SeederRunner(new FailingDatabase(), $registry)))->handle(
            new Input([]),
            new Output(fopen('php://memory', 'r+'), $stderr)
        );

        self::assertSame(1, $exit);
        rewind($stderr);
        self::assertSame('Database query failed.' . PHP_EOL, stream_get_contents($stderr));
    }
}
