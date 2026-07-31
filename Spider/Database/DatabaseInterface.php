<?php

declare(strict_types=1);

namespace Spider\Database;

interface DatabaseInterface
{
    /** @param array<int|string, mixed> $params */
    public function query(string $sql, array $params = []): \PDOStatement;
    public function lastInsertId(): string;
    public function beginTransaction(): bool;
    public function commit(): bool;
    public function rollBack(): bool;

    /**
     * Run $callback inside a transaction: committed if it returns normally,
     * rolled back (and the exception re-thrown) if it throws. A call nested
     * inside another transaction() joins the outer transaction rather than
     * starting a new one.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed;
}
