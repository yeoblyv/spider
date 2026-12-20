<?php

declare(strict_types=1);

namespace Tests\Integration\Database\Seeding;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Seeding\SeederInterface;
use Spider\Database\Seeding\SeederRegistry;
use Spider\Database\Seeding\SeederRunner;
use Tests\Fixtures\Database\TestDatabase;

final class SeederRunnerTest extends TestCase
{
    private DatabaseInterface $db;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();
        $this->db->query('CREATE TABLE tags (id ' . TestDatabase::autoIncrementPrimaryKey($this->db) . ', name TEXT NOT NULL)');
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->db);
    }

    public function test_it_runs_every_registered_seeder_in_order(): void
    {
        $registry = new SeederRegistry();
        $registry->add($this->seederInserting('first'));
        $registry->add($this->seederInserting('second'));

        (new SeederRunner($this->db, $registry))->run();

        $names = array_column($this->db->query('SELECT name FROM tags ORDER BY id')->fetchAll(), 'name');
        self::assertSame(['first', 'second'], $names);
    }

    public function test_a_failing_seeder_rolls_back_its_own_work(): void
    {
        $registry = new SeederRegistry();
        $registry->add(new class () implements SeederInterface {
            public function run(DatabaseInterface $db): void
            {
                $db->query("INSERT INTO tags (name) VALUES ('doomed')");
                throw new \RuntimeException('seeder failed');
            }
        });

        try {
            (new SeederRunner($this->db, $registry))->run();
        } catch (\RuntimeException) {
            // Assertion is the row count below.
        }

        $count = $this->db->query('SELECT COUNT(*) AS c FROM tags')->fetch();
        self::assertSame(0, (int)$count['c']);
    }

    private function seederInserting(string $name): SeederInterface
    {
        return new class ($name) implements SeederInterface {
            public function __construct(private readonly string $name)
            {
            }
            public function run(DatabaseInterface $db): void
            {
                $db->query('INSERT INTO tags (name) VALUES (?)', [$this->name]);
            }
        };
    }
}
