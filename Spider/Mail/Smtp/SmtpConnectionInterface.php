<?php

declare(strict_types=1);

namespace Spider\Mail\Smtp;

/**
 * The raw transport {@see SmtpMailer} speaks the SMTP protocol over — kept
 * as its own small interface (the same call made for {@see \Spider\Redis\RedisClientInterface}
 * and {@see \Spider\Console\Scheduling\ProcessRunnerInterface}) so tests can
 * fake an SMTP server's replies entirely in memory instead of needing a real
 * socket or SMTP server.
 */
interface SmtpConnectionInterface
{
    /** @throws SmtpException When the connection cannot be established. */
    public function connect(string $host, int $port, float $timeoutSeconds, bool $useTls): void;

    public function write(string $data): void;

    /** One line of the server's response, with the trailing CRLF stripped. @throws SmtpException On EOF or a read error. */
    public function readLine(): string;

    /** Upgrades an already-open plaintext connection to TLS (the STARTTLS handshake). */
    public function enableCrypto(): void;

    public function close(): void;
}
