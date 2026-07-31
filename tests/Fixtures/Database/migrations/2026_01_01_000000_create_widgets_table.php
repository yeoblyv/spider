<?php

declare(strict_types=1);

use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationInterface;

return new class () implements MigrationInterface {
    public function up(DatabaseInterface $db): void
    {
        $db->query('CREATE TABLE widgets (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
    }

    public function down(DatabaseInterface $db): void
    {
        $db->query('DROP TABLE widgets');
    }
};
