<?php

declare(strict_types=1);

namespace Spider\Mail\Smtp;

/** {@see SmtpConnectionInterface} over a real TCP socket, via PHP's stream functions — no PHPMailer/Symfony Mailer, just sockets. */
final class StreamSmtpConnection implements SmtpConnectionInterface
{
    /** @var resource|null */
    private $stream;

    public function connect(string $host, int $port, float $timeoutSeconds, bool $useTls): void
    {
        $scheme = $useTls ? 'ssl' : 'tcp';
        $stream = @stream_socket_client(
            "{$scheme}://{$host}:{$port}",
            $errorCode,
            $errorMessage,
            $timeoutSeconds
        );

        if ($stream === false) {
            throw new SmtpException("Could not connect to {$host}:{$port}: {$errorMessage} ({$errorCode})");
        }

        $this->stream = $stream;
    }

    public function write(string $data): void
    {
        $stream = $this->requireStream();
        $length = strlen($data);
        $written = 0;

        while ($written < $length) {
            $result = fwrite($stream, substr($data, $written));
            if ($result === false || $result === 0) {
                throw new SmtpException('Failed writing to the SMTP connection.');
            }
            $written += $result;
        }
    }

    public function readLine(): string
    {
        $stream = $this->requireStream();
        $line = fgets($stream);
        if ($line === false) {
            throw new SmtpException('The SMTP connection closed unexpectedly.');
        }

        return rtrim($line, "\r\n");
    }

    /**
     * @throws SmtpException When the server sent more data after its STARTTLS
     *                       reply, or the TLS handshake fails.
     */
    public function enableCrypto(): void
    {
        $stream = $this->requireStream();
        // Bytes already buffered were sent in plaintext before the handshake;
        // read after it, they would pass for replies over TLS.
        if (stream_get_meta_data($stream)['unread_bytes'] > 0) {
            throw new SmtpException('The SMTP server sent data before the TLS handshake.');
        }
        $result = stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($result !== true) {
            throw new SmtpException('STARTTLS negotiation failed.');
        }
    }

    public function close(): void
    {
        if ($this->stream !== null) {
            fclose($this->stream);
            $this->stream = null;
        }
    }

    /** @return resource */
    private function requireStream()
    {
        if ($this->stream === null) {
            throw new SmtpException('Not connected.');
        }

        return $this->stream;
    }
}
