<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Database\Migration\MigrationException;
use Spider\Database\Migration\MigrationRunner;

/**
 * Rolls back the most recent migration or migrations.
 *
 * @since 1.0.0
 */
final class MigrateRollbackCommand implements CommandInterface
{
    public function __construct(private readonly MigrationRunner $runner)
    {
    }

    public function name(): string
    {
        return 'migrate:rollback';
    }

    public function description(): string
    {
        return 'Roll back the most recent migration (--step=N for more).';
    }

    public function handle(Input $input, Output $output): int
    {
        $rawStep = $input->option('step');
        $steps = 1;
        if ($rawStep !== null) {
            if (!is_string($rawStep) || !ctype_digit($rawStep) || (int)$rawStep < 1) {
                $output->error('Usage: migrate:rollback [--step=N]');

                return 1;
            }
            $steps = (int)$rawStep;
        }

        try {
            $versions = $this->runner->down($steps);
            if ($versions === []) {
                $output->line('Nothing to roll back.');
            } else {
                foreach ($versions as $version) {
                    $output->line("Rolled back: {$version}");
                }
            }

            return 0;
        } catch (MigrationException $e) {
            $output->error($e->getMessage());
            $output->error('See the application log for the database error.');
            $output->error('Run migrate:status to see which migrations were applied.');

            return 1;
        } catch (\RuntimeException $e) {
            $output->error($e->getMessage());

            return 1;
        } catch (\Throwable $e) {
            $output->error(sprintf('%s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));

            return 1;
        }
    }
}
