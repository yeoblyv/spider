<?php

declare(strict_types=1);

namespace Spider\Database\MySQL;

use PDO;

/**
 * How {@see Connection} reaches the MySQL server: over TCP or a Unix socket,
 * with or without TLS, and whether PHP keeps the connection open between
 * requests.
 *
 * TLS is on when $sslCa names the CA certificate file that signed the
 * server's certificate. The server certificate and its host name are then
 * verified against it unless $sslVerifyServerCert is false.
 *
 * Persistent connections are off by default. A persistent connection keeps
 * its session state for the next request served by the same PHP process:
 * user variables, session settings, temporary tables and named locks.
 *
 * @since 1.0.0
 */
final readonly class ConnectionOptions
{
    /**
     * @param string|null $unixSocket Path of the server's Unix socket; the host and port are then not used.
     * @param string|null $sslCa Path of the CA certificate file; null connects without TLS.
     * @param bool $sslVerifyServerCert Whether the server certificate must be valid for the host; used only with $sslCa.
     * @param bool $persistent Whether PHP keeps the connection open for later requests.
     */
    public function __construct(
        public ?string $unixSocket = null,
        public ?string $sslCa = null,
        public bool $sslVerifyServerCert = true,
        public bool $persistent = false,
    ) {
    }

    /**
     * The pdo_mysql DSN for the database, always with the utf8mb4 character set.
     *
     * With a Unix socket the DSN names no host, so the driver uses the socket
     * instead of TCP.
     */
    public function dsn(string $host, int $port, string $database): string
    {
        if ($this->unixSocket !== null) {
            return sprintf('mysql:unix_socket=%s;dbname=%s;charset=utf8mb4', $this->unixSocket, $database);
        }

        return sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database);
    }

    /**
     * The PDO driver options: exceptions on errors, associative fetches,
     * native prepared statements, the persistent flag and, with a CA file,
     * the TLS options.
     *
     * @return array<int, mixed>
     * @throws \RuntimeException When TLS is requested but the pdo_mysql extension is not loaded.
     */
    public function pdoAttributes(): array
    {
        $attributes = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => $this->persistent,
        ];

        if ($this->sslCa !== null) {
            $attributes[self::mysqlAttribute('ATTR_SSL_CA')] = $this->sslCa;
            $attributes[self::mysqlAttribute('ATTR_SSL_VERIFY_SERVER_CERT')] = $this->sslVerifyServerCert;
        }

        return $attributes;
    }

    /**
     * Resolves a pdo_mysql attribute by name: Pdo\Mysql exists from PHP 8.4,
     * and the PDO::MYSQL_* aliases are deprecated from PHP 8.5.
     *
     * @throws \RuntimeException When neither constant is defined.
     */
    private static function mysqlAttribute(string $name): int
    {
        foreach (['Pdo\\Mysql::' . $name, 'PDO::MYSQL_' . $name] as $constant) {
            if (defined($constant)) {
                $value = constant($constant);
                if (is_int($value)) {
                    return $value;
                }
            }
        }

        throw new \RuntimeException('MySQL TLS options need the pdo_mysql extension.');
    }
}
