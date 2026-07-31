<?php

declare(strict_types=1);

use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationInterface;

/** The `login_throttle` table backing {@see \Spider\Security\Auth\Throttle\DatabaseThrottleStore}. */
return new class () implements MigrationInterface {
    public function up(DatabaseInterface $db): void
    {
        $db->query(
            'CREATE TABLE login_throttle (' .
            'throttle_key VARCHAR(255) PRIMARY KEY, ' .
            'attempts INT NOT NULL, ' .
            'last_attempt_at DATETIME NOT NULL' .
            ')'
        );
    }

    public function down(DatabaseInterface $db): void
    {
        $db->query('DROP TABLE login_throttle');
    }
};
