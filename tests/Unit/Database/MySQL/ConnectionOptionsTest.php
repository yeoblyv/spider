<?php

declare(strict_types=1);

namespace Tests\Unit\Database\MySQL;

use PDO;
use PHPUnit\Framework\TestCase;
use Spider\Database\MySQL\ConnectionOptions;

/** Builds DSNs and PDO attributes without a MySQL server. */
final class ConnectionOptionsTest extends TestCase
{
    public function test_the_default_dsn_uses_tcp_and_utf8mb4(): void
    {
        self::assertSame(
            'mysql:host=db.internal;port=3307;dbname=app;charset=utf8mb4',
            (new ConnectionOptions())->dsn('db.internal', 3307, 'app'),
        );
    }

    public function test_a_unix_socket_replaces_host_and_port_in_the_dsn(): void
    {
        $dsn = (new ConnectionOptions(unixSocket: '/run/mysqld/mysqld.sock'))->dsn('db.internal', 3307, 'app');

        self::assertSame('mysql:unix_socket=/run/mysqld/mysqld.sock;dbname=app;charset=utf8mb4', $dsn);
    }

    public function test_the_default_attributes_are_not_persistent_and_have_no_tls(): void
    {
        self::assertSame([
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false,
        ], (new ConnectionOptions())->pdoAttributes());
    }

    public function test_persistent_connections_can_be_turned_on(): void
    {
        self::assertTrue((new ConnectionOptions(persistent: true))->pdoAttributes()[PDO::ATTR_PERSISTENT]);
    }

    public function test_a_ca_file_adds_the_tls_attributes_with_verification_on(): void
    {
        $this->requirePdoMysql();

        $attributes = (new ConnectionOptions(sslCa: '/etc/mysql/ca.pem'))->pdoAttributes();

        self::assertSame('/etc/mysql/ca.pem', $attributes[self::mysqlAttribute('ATTR_SSL_CA')]);
        self::assertTrue($attributes[self::mysqlAttribute('ATTR_SSL_VERIFY_SERVER_CERT')]);
        self::assertFalse($attributes[PDO::ATTR_PERSISTENT]);
    }

    public function test_verification_can_be_turned_off(): void
    {
        $this->requirePdoMysql();

        $attributes = (new ConnectionOptions(sslCa: '/etc/mysql/ca.pem', sslVerifyServerCert: false))->pdoAttributes();

        self::assertFalse($attributes[self::mysqlAttribute('ATTR_SSL_VERIFY_SERVER_CERT')]);
    }

    public function test_verification_without_a_ca_file_adds_no_tls_attribute(): void
    {
        self::assertCount(4, (new ConnectionOptions(sslVerifyServerCert: false))->pdoAttributes());
    }

    public function test_resolving_the_tls_attributes_triggers_no_deprecation(): void
    {
        $this->requirePdoMysql();

        $deprecations = [];
        set_error_handler(static function (int $level, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, E_DEPRECATED | E_USER_DEPRECATED);
        try {
            (new ConnectionOptions(sslCa: '/etc/mysql/ca.pem'))->pdoAttributes();
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
    }

    public function test_a_ca_file_without_pdo_mysql_is_rejected(): void
    {
        if (extension_loaded('pdo_mysql')) {
            self::markTestSkipped('Needs a PHP build without pdo_mysql.');
        }

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('pdo_mysql');

        (new ConnectionOptions(sslCa: '/etc/mysql/ca.pem'))->pdoAttributes();
    }

    private function requirePdoMysql(): void
    {
        if (!extension_loaded('pdo_mysql')) {
            self::markTestSkipped('The TLS attributes need the pdo_mysql extension.');
        }
    }

    /** The attribute id on this PHP version, looked up without touching the aliases PHP 8.5 deprecates. */
    private static function mysqlAttribute(string $name): int
    {
        $constant = class_exists('Pdo\\Mysql') ? 'Pdo\\Mysql::' . $name : 'PDO::MYSQL_' . $name;
        $value = constant($constant);
        self::assertIsInt($value);

        return $value;
    }
}
