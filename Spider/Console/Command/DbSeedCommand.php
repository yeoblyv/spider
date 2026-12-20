<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Database\Seeding\SeederRunner;

/**
 * Runs the application's registered seeders.
 *
 * @since 1.0.0
 */
final class DbSeedCommand implements CommandInterface
{
    public function __construct(private readonly SeederRunner $runner)
    {
    }

    public function name(): string
    {
        return 'db:seed';
    }

    public function description(): string
    {
        return 'Run the registered database seeders.';
    }

    public function handle(Input $input, Output $output): int
    {
        try {
            $count = $this->runner->run();
            $output->line($count === 0 ? 'Nothing to seed.' : "Seeded {$count} seeder(s).");

            return 0;
        } catch (\RuntimeException $e) {
            $output->error($e->getMessage());

            return 1;
        } catch (\Throwable $e) {
            $output->error(sprintf('%s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));

            return 1;
        }
    }
}
