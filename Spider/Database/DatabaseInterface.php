<?php
namespace Spider\Database;

interface DatabaseInterface
{
    public function query(string $sql, array $params = []): \PDOStatement;
    public function lastInsertId(): string;
    public function beginTransaction(): bool;
    public function commit(): bool;
    public function rollBack(): bool;
}