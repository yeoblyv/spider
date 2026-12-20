<?php

declare(strict_types=1);

namespace Tests\Fixtures\Database;

use Spider\Database\DatabaseInterface;

/** Database double that fails before reaching a driver. */
final class FailingDatabase implements DatabaseInterface
{
    /** @param array<int|string, mixed> $params */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        throw new \RuntimeException('Database query failed.');
    }

    public function lastInsertId(): string
    {
        return '';
    }

    public function beginTransaction(): bool
    {
        return true;
    }

    public function commit(): bool
    {
        return true;
    }

    public function rollBack(): bool
    {
        return true;
    }

    public function inTransaction(): bool
    {
        return false;
    }

    public function transaction(callable $callback): mixed
    {
        throw new \RuntimeException('Database query failed.');
    }
}
