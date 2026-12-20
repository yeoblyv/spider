<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Psr\Clock\ClockInterface;
use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Path\PathProvider;

final class MakeMigrationCommand implements CommandInterface
{
    /**
     * Relative to the application's private base path.
     *
     * @since 1.0.0
     */
    public const DIRECTORY = 'App/Database/Migrations';

    public function __construct(
        private readonly PathProvider $paths,
        private readonly ClockInterface $clock,
    ) {
    }

    public function name(): string
    {
        return 'make:migration';
    }

    public function description(): string
    {
        return 'Generate a new timestamped migration file under Private/App/Database/Migrations.';
    }

    public function handle(Input $input, Output $output): int
    {
        $name = $input->argument(0);
        if ($name === null) {
            $output->error('Usage: make:migration <snake_case_name>');

            return 1;
        }

        $dir = $this->paths->getBasePath('private') . '/' . self::DIRECTORY;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            $output->error("Could not create directory: \"{$dir}\".");

            return 1;
        }

        $filename = $this->clock->now()->format('Y_m_d_His') . "_{$name}.php";
        $path = "{$dir}/{$filename}";

        file_put_contents($path, $this->stub());
        $output->info("Created: {$path}");

        return 0;
    }

    private function stub(): string
    {
        return <<<'PHP'
        <?php

        declare(strict_types=1);

        use Spider\Database\DatabaseInterface;
        use Spider\Database\Migration\MigrationInterface;

        return new class () implements MigrationInterface {
            public function up(DatabaseInterface $db): void
            {
                //
            }

            public function down(DatabaseInterface $db): void
            {
                //
            }
        };

        PHP;
    }
}
