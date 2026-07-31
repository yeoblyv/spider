<?php

declare(strict_types=1);

namespace Spider\Database\Seeding;

use Spider\Database\DatabaseInterface;

/** Runs every registered seeder, each inside its own transaction. */
final class SeederRunner
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly SeederRegistry $registry,
    ) {
    }

    public function run(): void
    {
        foreach ($this->registry->all() as $seeder) {
            $this->db->transaction(function () use ($seeder): void {
                $seeder->run($this->db);
            });
        }
    }
}
