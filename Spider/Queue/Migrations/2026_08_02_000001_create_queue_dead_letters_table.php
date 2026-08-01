<?php

declare(strict_types=1);

use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationInterface;

/** The `queue_dead_letters` table backing {@see \Spider\Queue\DatabaseQueue}'s dead-letter path. */
return new class () implements MigrationInterface {
    public function up(DatabaseInterface $db): void
    {
        $db->query(
            'CREATE TABLE queue_dead_letters (' .
            'id VARCHAR(64) PRIMARY KEY, ' .
            'queue VARCHAR(255) NOT NULL, ' .
            'payload TEXT NOT NULL, ' .
            'attempts INT NOT NULL, ' .
            'error TEXT NOT NULL, ' .
            'failed_at DATETIME NOT NULL' .
            ')'
        );
    }

    public function down(DatabaseInterface $db): void
    {
        $db->query('DROP TABLE queue_dead_letters');
    }
};
