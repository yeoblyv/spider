<?php

declare(strict_types=1);

namespace Tests\Fixtures\Database;

use Spider\Database\DatabaseInterface;

/**
 * Decorates a database and records every statement with its parameters, so
 * a test can check the SQL a caller generated as well as its result.
 */
final class RecordingDatabase implements DatabaseInterface
{
    /** @var list<array{sql: string, params: array<int|string, mixed>}> */
    private array $statements = [];

    public function __construct(private readonly DatabaseInterface $inner)
    {
    }

    /** @return list<array{sql: string, params: array<int|string, mixed>}> */
    public function statements(): array
    {
        return $this->statements;
    }

    /** @return array{sql: string, params: array<int|string, mixed>} */
    public function last(): array
    {
        $last = end($this->statements);
        if ($last === false) {
            throw new \LogicException('No statement was recorded.');
        }

        return $last;
    }

    /** @param array<int|string, mixed> $params */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        $this->statements[] = ['sql' => $sql, 'params' => $params];

        return $this->inner->query($sql, $params);
    }

    public function lastInsertId(): string
    {
        return $this->inner->lastInsertId();
    }

    public function beginTransaction(): bool
    {
        return $this->inner->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->inner->commit();
    }

    public function rollBack(): bool
    {
        return $this->inner->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->inner->inTransaction();
    }

    public function transaction(callable $callback): mixed
    {
        return $this->inner->transaction($callback);
    }
}
