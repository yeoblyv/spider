<?php

declare(strict_types=1);

namespace Spider\Database\MySQL;

use PDO;
use PDOException;
use Psr\Log\LoggerInterface;
use Spider\Database\DatabaseInterface;
use Spider\Database\TransactionalTrait;

/**
 * PDO-backed MySQL connection.
 *
 * Driver exceptions are logged and rethrown as generic RuntimeExceptions so
 * that low-level messages (which may reference connection details) never reach
 * the caller or an error page.
 */
class Connection implements DatabaseInterface
{
    use TransactionalTrait;

    private PDO $pdo;
    private LoggerInterface $log;

    public function __construct(
        string $host,
        string $database,
        string $username,
        string $password,
        int $port,
        LoggerInterface $logger
    ) {
        $this->log = $logger;

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, 'utf8mb4');

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => true,
        ];

        try {
            $this->pdo = new PDO($dsn, $username, $password, $options);
            $this->log->debug("DB Connected: {$database} @ {$host}");
        } catch (PDOException $e) {
            $this->log->critical('DB Connection Failed: ' . $e->getMessage(), [
                'code' => $e->getCode(),
            ]);

            throw new \RuntimeException('Database Connection Failed.');
        }
    }

    /** @param array<int|string, mixed> $params */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        $this->log->debug("SQL Query: {$sql}", ['params' => $params]);

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            $this->log->error('SQL Error: ' . $e->getMessage(), [
                'query' => $sql,
                'params' => $params,
            ]);

            throw new \RuntimeException('SQL Execution Error.');
        }
    }

    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    public function beginTransaction(): bool
    {
        $this->log->debug('DB: Begin Transaction');
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        $this->log->debug('DB: Commit');
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        $this->log->warning('DB: Rollback');
        return $this->pdo->rollBack();
    }
}
