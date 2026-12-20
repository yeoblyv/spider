<?php

declare(strict_types=1);

use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationInterface;

/** The `articles` table behind the sample /search page and /api/v1/search. */
return new class () implements MigrationInterface {
    public function up(DatabaseInterface $db): void
    {
        $db->query(
            'CREATE TABLE articles (' .
            'id INT NOT NULL PRIMARY KEY, ' .
            'title VARCHAR(255) NOT NULL, ' .
            'content TEXT NOT NULL, ' .
            'created_at DATETIME NOT NULL' .
            ')'
        );
    }

    public function down(DatabaseInterface $db): void
    {
        $db->query('DROP TABLE articles');
    }
};
