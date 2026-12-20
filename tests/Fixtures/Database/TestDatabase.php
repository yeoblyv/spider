<?php

declare(strict_types=1);

namespace Tests\Fixtures\Database;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Spider\Database\DatabaseInterface;
use Spider\Database\MySQL\Connection;
use Spider\Database\MySQL\ConnectionOptions;

/**
 * Database for integration tests: in-memory SQLite by default, the production
 * MySQL driver when SPIDER_TEST_MYSQL_HOST is set.
 *
 * MySQL runs use one schema (SPIDER_TEST_MYSQL_DATABASE, default spider_test)
 * whose tables are dropped on every create().
 */
final class TestDatabase
{
    public static function mysqlConfigured(): bool
    {
        return self::env('SPIDER_TEST_MYSQL_HOST', '') !== '';
    }

    /** @param LoggerInterface|null $logger Receives the MySQL driver's log entries; SQLite ignores it. */
    public static function create(?LoggerInterface $logger = null): DatabaseInterface
    {
        if (!self::mysqlConfigured()) {
            return new SqliteDatabase();
        }

        $host = self::env('SPIDER_TEST_MYSQL_HOST', '');
        $port = (int) self::env('SPIDER_TEST_MYSQL_PORT', '3306');
        $user = self::env('SPIDER_TEST_MYSQL_USER', 'root');
        $password = self::env('SPIDER_TEST_MYSQL_PASSWORD', '');
        $database = self::env('SPIDER_TEST_MYSQL_DATABASE', 'spider_test');

        self::dropAllTables($host, $port, $user, $password, $database);

        return new Connection($host, $database, $user, $password, $port, $logger ?? new NullLogger());
    }

    /**
     * A MySQL connection to the configured test server with $options, leaving
     * its tables alone. Only for tests that check mysqlConfigured() first.
     */
    public static function mysql(ConnectionOptions $options = new ConnectionOptions()): Connection
    {
        return new Connection(
            self::env('SPIDER_TEST_MYSQL_HOST', ''),
            self::env('SPIDER_TEST_MYSQL_DATABASE', 'spider_test'),
            self::env('SPIDER_TEST_MYSQL_USER', 'root'),
            self::env('SPIDER_TEST_MYSQL_PASSWORD', ''),
            (int) self::env('SPIDER_TEST_MYSQL_PORT', '3306'),
            new NullLogger(),
            $options,
        );
    }

    /** The CA file of the test server's certificate (SPIDER_TEST_MYSQL_SSL_CA), or null when TLS is not tested. */
    public static function mysqlSslCa(): ?string
    {
        $path = self::env('SPIDER_TEST_MYSQL_SSL_CA', '');

        return $path === '' ? null : $path;
    }

    /** The test server's Unix socket (SPIDER_TEST_MYSQL_SOCKET), or null when sockets are not tested. */
    public static function mysqlSocket(): ?string
    {
        $path = self::env('SPIDER_TEST_MYSQL_SOCKET', '');

        return $path === '' ? null : $path;
    }

    /**
     * Column definition for an auto-incrementing integer primary key in the
     * dialect of $db.
     */
    public static function autoIncrementPrimaryKey(DatabaseInterface $db): string
    {
        return $db instanceof Connection ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    }

    /**
     * Roll back a transaction a failed test left open, so the next test's
     * cleanup does not wait on its locks.
     */
    public static function release(DatabaseInterface $db): void
    {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
    }

    private static function dropAllTables(string $host, int $port, string $user, string $password, string $database): void
    {
        $admin = new \PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database),
            $user,
            $password,
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION],
        );
        $admin->exec('SET SESSION lock_wait_timeout = 10');
        $admin->exec('SET FOREIGN_KEY_CHECKS = 0');
        $tables = $admin->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        if ($tables !== false) {
            foreach ($tables->fetchAll(\PDO::FETCH_NUM) as $row) {
                $admin->exec('DROP TABLE `' . str_replace('`', '``', (string) $row[0]) . '`');
            }
        }
    }

    private static function env(string $name, string $default): string
    {
        $value = getenv($name);

        return $value === false ? $default : $value;
    }
}
