<?php

declare(strict_types=1);

use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationInterface;

return new class () implements MigrationInterface {
    public function up(DatabaseInterface $db): void
    {
        $db->query('ALTER TABLE widgets ADD COLUMN price INTEGER NOT NULL DEFAULT 0');
    }

    public function down(DatabaseInterface $db): void
    {
        $db->query('ALTER TABLE widgets DROP COLUMN price');
    }
};
