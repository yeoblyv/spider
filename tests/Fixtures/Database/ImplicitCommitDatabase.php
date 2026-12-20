<?php

declare(strict_types=1);

namespace Tests\Fixtures\Database;

use PDO;
use PDOException;
use Spider\Database\DatabaseInterface;
use Spider\Database\TransactionalTrait;

/**
 * SQLite fixture that mirrors MySQL's implicit commit around DDL.
 *
 * @internal
 */
final class ImplicitCommitDatabase implements DatabaseInterface
{
    use TransactionalTrait;

    private PDO $pdo;
    private bool $open = false;

    public function __construct()
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /** @param array<int|string, mixed> $params */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        if ($this->open && preg_match('/^\s*(CREATE|ALTER|DROP|RENAME|TRUNCATE)\b/i', $sql) === 1) {
            $this->pdo->exec('COMMIT');
            $this->open = false;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    public function beginTransaction(): bool
    {
        $result = $this->pdo->beginTransaction();
        $this->open = true;
        return $result;
    }

    public function commit(): bool
    {
        if (!$this->open) {
            throw new PDOException('There is no active transaction');
        }

        $this->open = false;
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        if (!$this->open) {
            throw new PDOException('There is no active transaction');
        }

        $this->open = false;
        return $this->pdo->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->open;
    }
}
