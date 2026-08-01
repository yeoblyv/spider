<?php

declare(strict_types=1);

use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationInterface;

/** The `queue_jobs` table backing {@see \Spider\Queue\DatabaseQueue}. */
return new class () implements MigrationInterface {
    public function up(DatabaseInterface $db): void
    {
        $db->query(
            'CREATE TABLE queue_jobs (' .
            'id VARCHAR(64) PRIMARY KEY, ' .
            'queue VARCHAR(255) NOT NULL, ' .
            'payload TEXT NOT NULL, ' .
            'attempts INT NOT NULL DEFAULT 0, ' .
            'available_at DATETIME NOT NULL, ' .
            'reserved_at DATETIME NULL, ' .
            'created_at DATETIME NOT NULL' .
            ')'
        );
        $db->query('CREATE INDEX queue_jobs_queue_available_idx ON queue_jobs (queue, available_at)');
    }

    public function down(DatabaseInterface $db): void
    {
        $db->query('DROP TABLE queue_jobs');
    }
};
