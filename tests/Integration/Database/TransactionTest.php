<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\TransactionalTrait;
use Tests\Fixtures\Database\ImplicitCommitDatabase;
use Tests\Fixtures\Database\TestDatabase;

final class TransactionTest extends TestCase
{
    private DatabaseInterface $db;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();
        $this->db->query('CREATE TABLE counters (id ' . TestDatabase::autoIncrementPrimaryKey($this->db) . ', value INTEGER)');
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->db);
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

    public function test_an_implicit_commit_inside_the_callback_does_not_throw(): void
    {
        $db = new ImplicitCommitDatabase();

        $db->transaction(function () use ($db): void {
            $db->query('CREATE TABLE committed (id INTEGER PRIMARY KEY)');
            $db->query('INSERT INTO committed (id) VALUES (1)');
        });

        self::assertSame(1, (int)$db->query('SELECT COUNT(*) AS c FROM committed')->fetch()['c']);
    }

    public function test_a_failure_after_an_implicit_commit_rethrows_the_callbacks_exception(): void
    {
        $db = new ImplicitCommitDatabase();

        $message = null;
        try {
            $db->transaction(function () use ($db): void {
                $db->query('CREATE TABLE committed (id INTEGER PRIMARY KEY)');
                throw new \RuntimeException('callback failure');
            });
        } catch (\RuntimeException $e) {
            $message = $e->getMessage();
        }
        self::assertSame('callback failure', $message);
    }

    public function test_a_failing_rollback_does_not_replace_the_callbacks_exception(): void
    {
        $db = new class () implements DatabaseInterface {
            use TransactionalTrait;

            private \PDO $pdo;

            public function __construct()
            {
                $this->pdo = new \PDO('sqlite::memory:');
                $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            }

            public function query(string $sql, array $params = []): \PDOStatement
            {
                $statement = $this->pdo->prepare($sql);
                $statement->execute($params);
                return $statement;
            }

            public function lastInsertId(): string
            {
                return $this->pdo->lastInsertId();
            }

            public function beginTransaction(): bool
            {
                return $this->pdo->beginTransaction();
            }

            public function commit(): bool
            {
                return $this->pdo->commit();
            }

            public function rollBack(): bool
            {
                throw new \RuntimeException('rollback failure');
            }

            public function inTransaction(): bool
            {
                return $this->pdo->inTransaction();
            }
        };

        $message = null;
        try {
            $db->transaction(function (): void {
                throw new \RuntimeException('callback failure');
            });
        } catch (\RuntimeException $e) {
            $message = $e->getMessage();
        }
        self::assertSame('callback failure', $message);
    }

    private function countRows(): int
    {
        $row = $this->db->query('SELECT COUNT(*) AS c FROM counters')->fetch();
        return (int)$row['c'];
    }
}
