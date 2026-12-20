<?php

declare(strict_types=1);

namespace Tests\Unit\Database\Migration;

use PDO;
use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationException;
use Spider\Database\Migration\MySqlMigrationLock;
use Spider\Database\TransactionalTrait;

final class MySqlMigrationLockTest extends TestCase
{
    public function test_acquire_binds_the_timeout_and_accepts_a_lock(): void
    {
        $db = new LockDatabase('1');
        $lock = new MySqlMigrationLock($db, 7);

        $lock->acquire();

        self::assertSame([7], $db->parameters);
        self::assertStringContainsString('GET_LOCK', $db->queries[0]);
    }

    public function test_acquire_reports_a_held_lock(): void
    {
        $this->expectException(MigrationException::class);
        $this->expectExceptionMessage('Another migration run holds the migration lock.');

        (new MySqlMigrationLock(new LockDatabase('0')))->acquire();
    }

    public function test_acquire_reports_an_unavailable_lock(): void
    {
        $this->expectException(MigrationException::class);
        $this->expectExceptionMessage('Could not acquire the migration lock.');

        (new MySqlMigrationLock(new LockDatabase(null)))->acquire();
    }

    public function test_release_issues_the_release_lock_query(): void
    {
        $db = new LockDatabase('1');
        $lock = new MySqlMigrationLock($db);

        $lock->release();

        self::assertCount(1, $db->queries);
        self::assertStringContainsString('RELEASE_LOCK', $db->queries[0]);
    }
}

/** @internal */
final class LockDatabase implements DatabaseInterface
{
    use TransactionalTrait;

    /** @var list<string> */
    public array $queries = [];
    /** @var array<int|string, mixed> */
    public array $parameters = [];

    private PDO $pdo;

    public function __construct(private readonly ?string $acquired)
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function query(string $sql, array $params = []): \PDOStatement
    {
        $this->queries[] = $sql;
        $this->parameters = $params;

        if (str_contains($sql, 'GET_LOCK')) {
            return $this->pdo->query('SELECT ' . ($this->acquired ?? 'NULL') . ' AS acquired');
        }
        if (str_contains($sql, 'RELEASE_LOCK')) {
            return $this->pdo->query('SELECT 1 AS released');
        }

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
        return $this->pdo->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }
}
