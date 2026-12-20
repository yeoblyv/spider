<?php

declare(strict_types=1);

namespace Spider\Database\Seeding;

use Spider\Database\DatabaseInterface;

/**
 * Runs every registered seeder, each inside its own transaction.
 *
 * @since 1.0.0
 */
final class SeederRunner
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly SeederRegistry $registry,
    ) {
    }

    /**
     * @return int The number of seeders run.
     * @since 1.0.0
     */
    public function run(): int
    {
        $count = 0;
        foreach ($this->registry->all() as $seeder) {
            $this->db->transaction(function () use ($seeder): void {
                $seeder->run($this->db);
            });
            $count++;
        }

        return $count;
    }
}
