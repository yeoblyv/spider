<?php

declare(strict_types=1);

namespace Tests\Integration\Mail;

use PHPUnit\Framework\TestCase;
use Spider\Mail\Smtp\SmtpException;
use Spider\Mail\Smtp\StreamSmtpConnection;

final class StreamSmtpConnectionTest extends TestCase
{
    /** @var resource|null */
    private $server;
    /** @var resource|null */
    private $peer;

    protected function tearDown(): void
    {
        foreach ([$this->peer, $this->server] as $stream) {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    public function test_data_sent_before_the_tls_handshake_is_refused(): void
    {
        $connection = $this->connectedClient();
        // A reply injected after the STARTTLS answer, in the same packet.
        $this->send("220 Ready to start TLS\r\n250 injected\r\n");

        self::assertSame('220 Ready to start TLS', $connection->readLine());

        $this->expectException(SmtpException::class);
        $this->expectExceptionMessage('The SMTP server sent data before the TLS handshake.');
        $connection->enableCrypto();
    }

    private function connectedClient(): StreamSmtpConnection
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
        self::assertNotFalse($server, $errorMessage);
        $this->server = $server;
        $port = (int) substr((string) strrchr((string) stream_socket_get_name($server, false), ':'), 1);

        $connection = new StreamSmtpConnection();
        $connection->connect('127.0.0.1', $port, 5.0, false);

        $peer = stream_socket_accept($server, 5.0);
        self::assertNotFalse($peer);
        $this->peer = $peer;

        return $connection;
    }

    private function send(string $bytes): void
    {
        self::assertNotNull($this->peer);
        fwrite($this->peer, $bytes);
        fflush($this->peer);
        // Let the whole packet reach the client's socket before it reads.
        usleep(50_000);
    }
}
