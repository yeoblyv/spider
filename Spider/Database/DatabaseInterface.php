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
}
