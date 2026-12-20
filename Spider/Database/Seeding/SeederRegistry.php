<?php

declare(strict_types=1);

namespace Spider\Database\Seeding;

/**
 * Ordered collection of seeders to run.
 *
 * @since 1.0.0
 */
final class SeederRegistry
{
    /** @var SeederInterface[] */
    private array $seeders = [];
    /** @var string[] */
    private array $paths = [];

    /** @since 1.0.0 */
    public function add(SeederInterface $seeder): void
    {
        $this->seeders[] = $seeder;
    }

    /**
     * Register a directory whose `*.php` files return SeederInterface instances.
     *
     * @since 1.0.0
     */
    public function addPath(string $path): void
    {
        $this->paths[] = rtrim($path, '/\\');
    }

    /** @return SeederInterface[] */
    public function all(): array
    {
        $seeders = $this->seeders;

        foreach ($this->paths as $path) {
            $files = glob($path . DIRECTORY_SEPARATOR . '*.php') ?: [];
            sort($files, SORT_STRING);
            foreach ($files as $file) {
                $seeder = require $file;
                if (!$seeder instanceof SeederInterface) {
                    throw new \RuntimeException("Seeder file must return a SeederInterface instance: \"{$file}\"");
                }
                $seeders[] = $seeder;
            }
        }

        return $seeders;
    }
}
