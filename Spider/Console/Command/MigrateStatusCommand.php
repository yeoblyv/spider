<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Database\Migration\MigrationRunner;
use Spider\Database\Migration\MigrationStatus;

/**
 * Prints the applied and pending migration versions.
 *
 * @since 1.0.0
 */
final class MigrateStatusCommand implements CommandInterface
{
    public function __construct(private readonly MigrationRunner $runner)
    {
    }

    public function name(): string
    {
        return 'migrate:status';
    }

    public function description(): string
    {
        return 'Show the status of every migration.';
    }

    public function handle(Input $input, Output $output): int
    {
        try {
            foreach ($this->runner->status() as $version => $status) {
                $output->line(($status === MigrationStatus::Applied ? 'Applied' : 'Pending') . '  ' . $version);
            }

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
