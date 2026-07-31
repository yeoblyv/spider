<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Database\SqliteDatabase;

final class TransactionTest extends TestCase
{
    private SqliteDatabase $db;

    protected function setUp(): void
    {
        $this->db = new SqliteDatabase();
        $this->db->query('CREATE TABLE counters (id INTEGER PRIMARY KEY, value INTEGER)');
    }

    public function test_it_commits_when_the_callback_returns_normally(): void
    {
        $this->db->transaction(function () {
            $this->db->query('INSERT INTO counters (value) VALUES (1)');
        });

        self::assertSame(1, $this->countRows());
    }

    public function test_it_returns_the_callbacks_value(): void
    {
        $result = $this->db->transaction(fn () => 42);

        self::assertSame(42, $result);
    }

    public function test_it_rethrows_the_callbacks_exception(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('boom');

        $this->db->transaction(function () {
            $this->db->query('INSERT INTO counters (value) VALUES (1)');
            throw new \RuntimeException('boom');
        });
    }

    public function test_it_rolls_back_when_the_callback_throws(): void
    {
        try {
            $this->db->transaction(function () {
                $this->db->query('INSERT INTO counters (value) VALUES (1)');
                throw new \RuntimeException('boom');
            });
        } catch (\RuntimeException) {
            // Assertion is the row count below; the exception itself is
            // covered by test_it_rethrows_the_callbacks_exception().
        }

        self::assertSame(0, $this->countRows());
    }

    public function test_a_nested_transaction_joins_the_outer_one(): void
    {
        $this->db->transaction(function () {
            $this->db->query('INSERT INTO counters (value) VALUES (1)');
            $this->db->transaction(function () {
                $this->db->query('INSERT INTO counters (value) VALUES (2)');
            });
        });

        self::assertSame(2, $this->countRows());
    }

    public function test_an_exception_in_a_nested_transaction_rolls_back_the_whole_outer_transaction(): void
    {
        try {
            $this->db->transaction(function () {
                $this->db->query('INSERT INTO counters (value) VALUES (1)');
                $this->db->transaction(function () {
                    throw new \RuntimeException('nested failure');
                });
            });
        } catch (\RuntimeException $e) {
            self::assertSame('nested failure', $e->getMessage());
        }

        self::assertSame(0, $this->countRows());
    }

    private function countRows(): int
    {
        $row = $this->db->query('SELECT COUNT(*) AS c FROM counters')->fetch();
        return (int)$row['c'];
    }
}
