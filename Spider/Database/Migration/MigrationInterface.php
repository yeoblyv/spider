<?php

declare(strict_types=1);

namespace Spider\Database\Migration;

use Spider\Database\DatabaseInterface;

/**
 * A single reversible schema change.
 *
 * A migration file returns an instance directly (an anonymous class
 * implementing this interface is the expected shape) rather than being
 * discovered by guessing a class name from the filename; see
 * {@see MigrationRegistry}.
 */
interface MigrationInterface
{
    public function up(DatabaseInterface $db): void;

    public function down(DatabaseInterface $db): void;
}
