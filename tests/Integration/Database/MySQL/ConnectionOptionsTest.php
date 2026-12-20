<?php

declare(strict_types=1);

namespace Tests\Integration\Database\MySQL;

use PHPUnit\Framework\TestCase;
use Spider\Database\MySQL\Connection;
use Spider\Database\MySQL\ConnectionOptions;
use Tests\Fixtures\Database\TestDatabase;

/**
 * Connection options against a real MySQL server; skipped unless
 * SPIDER_TEST_MYSQL_HOST is set. The TLS tests also need
 * SPIDER_TEST_MYSQL_SSL_CA and the socket test SPIDER_TEST_MYSQL_SOCKET.
 */
final class ConnectionOptionsTest extends TestCase
{
    protected function setUp(): void
    {
        if (!TestDatabase::mysqlConfigured()) {
            self::markTestSkipped('Set SPIDER_TEST_MYSQL_HOST to run the MySQL driver tests.');
        }
    }

    public function test_connections_are_not_persistent_by_default(): void
    {
        $first = TestDatabase::mysql();
        $second = TestDatabase::mysql();

        self::assertNotSame(self::connectionId($first), self::connectionId($second));
    }

    public function test_persistent_connections_reuse_one_server_session(): void
    {
        $first = TestDatabase::mysql(new ConnectionOptions(persistent: true));
        $second = TestDatabase::mysql(new ConnectionOptions(persistent: true));

        self::assertSame(self::connectionId($first), self::connectionId($second));
    }

    public function test_a_ca_file_turns_on_tls(): void
    {
        $ca = $this->requireSslCa();

        // The test server's certificate need not name the test host, so this
        // checks encryption only; the next test checks verification.
        $db = TestDatabase::mysql(new ConnectionOptions(sslCa: $ca, sslVerifyServerCert: false));

        self::assertNotSame('', self::sslCipher($db));
    }

    public function test_verification_rejects_a_certificate_from_another_ca(): void
    {
        $this->requireSslCa();
        $unrelatedCa = self::writeUnrelatedCa();

        try {
            $unverified = TestDatabase::mysql(new ConnectionOptions(sslCa: $unrelatedCa, sslVerifyServerCert: false));
            self::assertNotSame('', self::sslCipher($unverified));

            $verified = TestDatabase::mysql(new ConnectionOptions(sslCa: $unrelatedCa));
            try {
                $verified->query('SELECT 1');
                self::fail('A server certificate from another CA must be rejected.');
            } catch (\RuntimeException $e) {
                self::assertSame('Database Connection Failed.', $e->getMessage());
            }
        } finally {
            @unlink($unrelatedCa);
        }
    }

    public function test_a_unix_socket_replaces_tcp(): void
    {
        $socket = TestDatabase::mysqlSocket();
        if ($socket === null) {
            self::markTestSkipped('Set SPIDER_TEST_MYSQL_SOCKET to test Unix socket connections.');
        }

        $db = TestDatabase::mysql(new ConnectionOptions(unixSocket: $socket));
        $type = $db->query('SELECT CONNECTION_TYPE FROM performance_schema.threads WHERE PROCESSLIST_ID = CONNECTION_ID()')->fetchColumn();

        self::assertSame('Socket', $type);
    }

    private function requireSslCa(): string
    {
        $ca = TestDatabase::mysqlSslCa();
        if ($ca === null) {
            self::markTestSkipped('Set SPIDER_TEST_MYSQL_SSL_CA to the CA file of the test server to run the TLS tests.');
        }

        return $ca;
    }

    private static function connectionId(Connection $db): int
    {
        return (int) $db->query('SELECT CONNECTION_ID()')->fetchColumn();
    }

    /** The TLS cipher of the session, empty without TLS. */
    private static function sslCipher(Connection $db): string
    {
        $row = $db->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetch();

        return is_array($row) ? (string) $row['Value'] : '';
    }

    /** A self-signed CA certificate that signed nothing, in a temporary file. */
    private static function writeUnrelatedCa(): string
    {
        if (!extension_loaded('openssl')) {
            self::markTestSkipped('Needs the openssl extension to create a certificate.');
        }

        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $csr = $key === false ? false : openssl_csr_new(['commonName' => 'Spider unrelated test CA'], $key, ['digest_alg' => 'sha256']);
        $certificate = $key === false || $csr === false || $csr === true ? false : openssl_csr_sign($csr, null, $key, 1, ['digest_alg' => 'sha256']);
        if ($certificate === false || !openssl_x509_export($certificate, $pem)) {
            self::markTestSkipped('OpenSSL could not create a test certificate here.');
        }

        $path = tempnam(sys_get_temp_dir(), 'spider-ca-');
        self::assertIsString($path);
        file_put_contents($path, $pem);

        return $path;
    }
}
