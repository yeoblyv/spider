<?php

declare(strict_types=1);

use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationInterface;
use Tests\Fixtures\Database\TestDatabase;

return new class () implements MigrationInterface {
    public function up(DatabaseInterface $db): void
    {
        $db->query('CREATE TABLE widgets (id ' . TestDatabase::autoIncrementPrimaryKey($db) . ', name TEXT NOT NULL)');
    }

    public function down(DatabaseInterface $db): void
    {
        $db->query('DROP TABLE widgets');
    }
};
