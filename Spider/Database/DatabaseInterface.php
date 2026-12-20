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
     * Whether the driver currently has an open transaction.
     *
     * MySQL ends a transaction implicitly for DDL, so this may become false
     * while a transaction callback is still running.
     *
     * @since 1.0.0
     */
    public function inTransaction(): bool;

    /**
     * Run $callback inside a transaction: committed if it returns normally,
     * rolled back (and the exception re-thrown) if it throws. A call nested
     * inside another transaction() joins the outer transaction rather than
     * starting a new one.
     * A statement that commits implicitly, such as MySQL DDL, ends the
     * transaction early and later statements in the callback run in
     * autocommit mode.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed;
}
