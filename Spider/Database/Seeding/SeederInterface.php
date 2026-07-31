<?php

declare(strict_types=1);

namespace Spider\Database\Seeding;

use Spider\Database\DatabaseInterface;

/** Inserts sample or default data. Unlike a migration, a seeder is not version-tracked; running it again is the seeder's own responsibility to make safe. */
interface SeederInterface
{
    public function run(DatabaseInterface $db): void;
}
