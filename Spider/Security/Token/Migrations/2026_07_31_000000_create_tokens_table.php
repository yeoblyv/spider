<?php

declare(strict_types=1);

use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationInterface;

/**
 * The `tokens` table backing {@see \Spider\Security\Token\DatabaseTokenRepository}.
 * An application registers this directory via `MigrationRegistry::addPath()`
 * to opt in (see docs/plugin-architecture.md §2.7 for the same convention
 * applied to plugins).
 */
return new class () implements MigrationInterface {
    public function up(DatabaseInterface $db): void
    {
        $db->query(
            'CREATE TABLE tokens (' .
            'id VARCHAR(64) PRIMARY KEY, ' .
            'token_hash CHAR(64) NOT NULL UNIQUE, ' .
            'subject_id VARCHAR(64) NOT NULL, ' .
            'family VARCHAR(64) NOT NULL, ' .
            'kind VARCHAR(16) NOT NULL, ' .
            'scopes TEXT NOT NULL, ' .
            'expires_at DATETIME NOT NULL, ' .
            'revoked_at DATETIME NULL, ' .
            'created_at DATETIME NOT NULL' .
            ')'
        );
        $db->query('CREATE INDEX tokens_family_idx ON tokens (family)');
        $db->query('CREATE INDEX tokens_subject_id_idx ON tokens (subject_id)');
    }

    public function down(DatabaseInterface $db): void
    {
        $db->query('DROP TABLE tokens');
    }
};
