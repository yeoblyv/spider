<?php

declare(strict_types=1);

use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationInterface;

/** The `consent_log` table backing {@see \Spider\Compliance\Consent\DatabaseConsentLogger} — append-only, never updated or deleted. */
return new class () implements MigrationInterface {
    public function up(DatabaseInterface $db): void
    {
        $db->query(
            'CREATE TABLE consent_log (' .
            'id VARCHAR(64) PRIMARY KEY, ' .
            'subject_id VARCHAR(255) NOT NULL, ' .
            'purpose VARCHAR(255) NOT NULL, ' .
            'granted TINYINT NOT NULL, ' .
            'context TEXT NOT NULL, ' .
            'recorded_at DATETIME NOT NULL' .
            ')'
        );
        $db->query('CREATE INDEX consent_log_subject_purpose_idx ON consent_log (subject_id, purpose)');
    }

    public function down(DatabaseInterface $db): void
    {
        $db->query('DROP TABLE consent_log');
    }
};
