<?php

declare(strict_types=1);

use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationInterface;

/** The `rate_limits` table backing {@see \Spider\Http\RateLimit\DatabaseRateLimiter}. */
return new class () implements MigrationInterface {
    public function up(DatabaseInterface $db): void
    {
        $db->query(
            'CREATE TABLE rate_limits (' .
            'limiter_key VARCHAR(255) PRIMARY KEY, ' .
            'hits INT NOT NULL, ' .
            'window_expires_at DATETIME NOT NULL' .
            ')'
        );
    }

    public function down(DatabaseInterface $db): void
    {
        $db->query('DROP TABLE rate_limits');
    }
};
