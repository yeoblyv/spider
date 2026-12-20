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
 * Connects lazily on first use, not at construction, so building this object
 * (e.g. while assembling a request pipeline, before any request-level error
 * handling is active) never touches the network. Only an actual
 * query/transaction can fail against an unreachable database, and it fails
 * from inside whatever try/catch is already handling that request rather
 * than aborting bootstrap with an uncaught exception.
 *
 * Driver exceptions are logged and rethrown as generic RuntimeExceptions so
 * that low-level messages (which may reference connection details) never reach
 * the caller or an error page.
 *
 * {@see ConnectionOptions} selects a Unix socket, TLS and persistent
 * connections; by default it connects over TCP without TLS and the
 * connection does not outlive the request.
 */
class Connection implements DatabaseInterface
{
    use TransactionalTrait;

    private ?PDO $pdo = null;

    public function __construct(
        private readonly string $host,
        private readonly string $database,
        private readonly string $username,
        #[\SensitiveParameter]
        private readonly string $password,
        private readonly int $port,
        private readonly LoggerInterface $log,
        private readonly ConnectionOptions $options = new ConnectionOptions(),
    ) {
    }

    /**
     * Logs the statement text and the number of bound values, never the
     * values themselves; a driver error is logged with the values it echoes
     * replaced by '?'.
     *
     * @param array<int|string, mixed> $params
     */
    public function query(string $sql, #[\SensitiveParameter] array $params = []): \PDOStatement
    {
        $this->log->debug('SQL Query: {sql}', ['sql' => $sql, 'param_count' => count($params)]);

        try {
            $stmt = $this->pdo()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            $this->log->error('SQL Error [{sqlstate}]: {message}', [
                'sqlstate' => self::sqlState($e),
                'message' => ErrorMessageRedactor::redact($e->getMessage()),
                'query' => $sql,
                'param_count' => count($params),
            ]);

            throw new \RuntimeException('SQL Execution Error.');
        }
    }

    public function lastInsertId(): string
    {
        return $this->pdo()->lastInsertId();
    }

    public function beginTransaction(): bool
    {
        $this->log->debug('DB: Begin Transaction');
        return $this->pdo()->beginTransaction();
    }

    public function commit(): bool
    {
        $this->log->debug('DB: Commit');
        return $this->pdo()->commit();
    }

    public function rollBack(): bool
    {
        $this->log->warning('DB: Rollback');
        return $this->pdo()->rollBack();
    }

    /**
     * Report whether the current PDO session has an open transaction.
     *
     * The connection remains lazy and is not opened by this method.
     *
     * @since 1.0.0
     */
    public function inTransaction(): bool
    {
        return $this->pdo !== null && $this->pdo->inTransaction();
    }

    private function pdo(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        $dsn = $this->options->dsn($this->host, $this->port, $this->database);
        $attributes = $this->options->pdoAttributes();

        try {
            $this->pdo = new PDO($dsn, $this->username, $this->password, $attributes);
            $this->log->debug("DB Connected: {$this->database} @ {$this->host}");

            return $this->pdo;
        } catch (PDOException $e) {
            $this->log->critical('DB Connection Failed: {message}', [
                'message' => ErrorMessageRedactor::redact($e->getMessage()),
                'code' => $e->getCode(),
            ]);

            throw new \RuntimeException('Database Connection Failed.');
        }
    }

    private static function sqlState(PDOException $e): string
    {
        $state = $e->errorInfo[0] ?? null;

        return is_string($state) && $state !== '' ? $state : (string)$e->getCode();
    }
}
