<?php

namespace Spider\Database;

/**
 * Static entry point for query building against a single shared connection.
 *
 * The connection is supplied lazily via {@see DB::setResolver()} so that the
 * facade and container-managed services operate on the same instance without a
 * hard bootstrap ordering dependency.
 */
class DB
{
    /** @var DatabaseInterface */
    private static $connection;

    /** @var callable|null */
    private static $resolver;

    /**
     * Register a callback that produces the connection on first use.
     */
    public static function setResolver(callable $callback): void
    {
        self::$resolver = $callback;
    }

    /**
     * Set the connection explicitly, bypassing the resolver.
     */
    public static function setConnection(DatabaseInterface $conn): void
    {
        self::$connection = $conn;
    }

    private static function getConnection(): DatabaseInterface
    {
        if (!isset(self::$connection)) {
            if (self::$resolver) {
                self::$connection = call_user_func(self::$resolver);
            } else {
                throw new \RuntimeException("Database connection not initialized and no resolver set.");
            }
        }
        return self::$connection;
    }

    /**
     * Begin a query builder chain, e.g. DB::table('users')->where(...)->get().
     */
    public static function table(string $name): Query
    {
        $query = new Query(self::getConnection());
        return $query->table($name);
    }

    /**
     * Execute a raw parameterized statement.
     */
    public static function query(string $sql, array $params = [])
    {
        return self::getConnection()->query($sql, $params);
    }
}
