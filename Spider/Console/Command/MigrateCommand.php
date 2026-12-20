<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Database\Migration\MigrationException;
use Spider\Database\Migration\MigrationRunner;

/**
 * Applies every pending migration.
 *
 * @since 1.0.0
 */
final class MigrateCommand implements CommandInterface
{
    public function __construct(private readonly MigrationRunner $runner)
    {
    }

    public function name(): string
    {
        return 'migrate';
    }

    public function description(): string
    {
        return 'Apply every pending migration.';
    }

    public function handle(Input $input, Output $output): int
    {
        try {
            $versions = $this->runner->up();
            if ($versions === []) {
                $output->line('Nothing to migrate.');
            } else {
                foreach ($versions as $version) {
                    $output->line("Applied: {$version}");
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
            $output->error(self::unexpected($e));

            return 1;
        }
    }

    private static function unexpected(\Throwable $e): string
    {
        return sprintf('%s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine());
    }
}
