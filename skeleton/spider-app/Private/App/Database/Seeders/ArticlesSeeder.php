<?php

declare(strict_types=1);

use Spider\Database\DatabaseInterface;
use Spider\Database\Seeding\SeederInterface;

/**
 * Three sample articles for the /search page. Safe to run again: the rows
 * have fixed ids and are replaced, never duplicated.
 */
return new class () implements SeederInterface {
    private const ARTICLES = [
        [1, 'Getting started with Spider', 'Create a project, run the migrations and open the welcome page.', '2026-01-05 09:00:00'],
        [2, 'Routing requests to controllers', 'Routes map an HTTP method and path to a controller action.', '2026-01-12 09:00:00'],
        [3, 'Writing your first migration', 'Migrations version the database schema alongside the code.', '2026-01-19 09:00:00'],
    ];

    public function run(DatabaseInterface $db): void
    {
        $db->transaction(function () use ($db): void {
            $db->query('DELETE FROM articles WHERE id IN (1, 2, 3)');
            foreach (self::ARTICLES as [$id, $title, $content, $createdAt]) {
                $db->query(
                    'INSERT INTO articles (id, title, content, created_at) VALUES (?, ?, ?, ?)',
                    [$id, $title, $content, $createdAt]
                );
            }
        });
    }
};
