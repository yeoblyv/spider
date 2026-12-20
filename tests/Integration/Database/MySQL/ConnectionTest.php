<?php

declare(strict_types=1);

namespace Tests\Integration\Database\MySQL;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Tests\Fixtures\Database\TestDatabase;
use Tests\Fixtures\Log\InMemoryLogger;

/** Exercises the production MySQL driver; skipped unless SPIDER_TEST_MYSQL_HOST is set. */
final class ConnectionTest extends TestCase
{
    private DatabaseInterface $db;

    protected function setUp(): void
    {
        if (!TestDatabase::mysqlConfigured()) {
            self::markTestSkipped('Set SPIDER_TEST_MYSQL_HOST to run the MySQL driver tests.');
        }
        $this->db = TestDatabase::create();
        $this->db->query('CREATE TABLE numbers (id ' . TestDatabase::autoIncrementPrimaryKey($this->db) . ', value INT NOT NULL)');
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            TestDatabase::release($this->db);
        }
    }

    public function test_a_query_round_trip_returns_native_integers(): void
    {
        $this->db->query('INSERT INTO numbers (value) VALUES (?)', [42]);

        $row = $this->db->query('SELECT id, value FROM numbers')->fetch();

        self::assertIsArray($row);
        self::assertSame(42, $row['value']);
        self::assertIsInt($row['id']);
    }

    public function test_transaction_commits_and_rolls_back(): void
    {
        $this->db->transaction(fn () => $this->db->query('INSERT INTO numbers (value) VALUES (1)'));
        try {
            $this->db->transaction(function (): void {
                $this->db->query('INSERT INTO numbers (value) VALUES (2)');
                throw new \DomainException('abort');
            });
        } catch (\DomainException) {
        }

        self::assertSame([1], array_map('intval', $this->db->query('SELECT value FROM numbers')->fetchAll(\PDO::FETCH_COLUMN)));
    }

    public function test_ddl_ends_an_open_transaction(): void
    {
        $this->db->beginTransaction();
        self::assertTrue($this->db->inTransaction());

        $this->db->query('CREATE TABLE implicit_commit (id INT PRIMARY KEY)');

        self::assertFalse($this->db->inTransaction());
    }

    public function test_invalid_sql_throws_a_generic_error_without_driver_text(): void
    {
        try {
            $this->db->query('SELECT * FROM table_that_does_not_exist');
            self::fail('Invalid SQL must throw.');
        } catch (\RuntimeException $e) {
            self::assertSame('SQL Execution Error.', $e->getMessage());
            self::assertNull($e->getPrevious());
        }
    }

    public function test_a_failing_insert_logs_no_bound_value(): void
    {
        $logger = new InMemoryLogger();
        $db = TestDatabase::create($logger);
        $db->query('CREATE TABLE emails (address VARCHAR(255) NOT NULL PRIMARY KEY)');
        $db->query('INSERT INTO emails (address) VALUES (?)', ['alice@example.com']);

        try {
            $db->query('INSERT INTO emails (address) VALUES (?)', ['alice@example.com']);
            self::fail('A duplicate key must throw.');
        } catch (\RuntimeException $e) {
            self::assertSame('SQL Execution Error.', $e->getMessage());
        }

        $logged = (string) json_encode($logger->records());
        self::assertStringContainsString('"sqlstate":"23000"', $logged);
        self::assertStringContainsString('"param_count":1', $logged);
        self::assertStringNotContainsString('alice@example.com', $logged);
    }
}
