<?php

declare(strict_types=1);

namespace Tests\Fixtures\Mail;

use Spider\Mail\Smtp\SmtpConnectionInterface;
use Spider\Mail\Smtp\SmtpException;

/** A scripted, in-memory stand-in for a real SMTP server connection, per docs/testing.md §4 — no real socket or network involved. */
final class SpySmtpConnection implements SmtpConnectionInterface
{
    /** @var list<string> */
    private array $responseQueue;
    /** @var list<string> */
    private array $written = [];
    /** @var list<string> */
    private array $events = [];
    private bool $cryptoEnabled = false;
    private bool $closed = false;

    public ?string $connectedHost = null;
    public ?int $connectedPort = null;
    public ?float $connectedTimeoutSeconds = null;
    public ?bool $connectedUseTls = null;

    /** @param list<string> $responseQueue Each entry is one server response line, in the order they'll be consumed by readLine(). */
    public function __construct(array $responseQueue)
    {
        $this->responseQueue = $responseQueue;
    }

    public function connect(string $host, int $port, float $timeoutSeconds, bool $useTls): void
    {
        $this->connectedHost = $host;
        $this->connectedPort = $port;
        $this->connectedTimeoutSeconds = $timeoutSeconds;
        $this->connectedUseTls = $useTls;
    }

    public function write(string $data): void
    {
        $this->written[] = $data;
        $this->events[] = 'write ' . $data;
    }

    public function readLine(): string
    {
        if ($this->responseQueue === []) {
            throw new SmtpException('SpySmtpConnection: no more scripted responses.');
        }

        return array_shift($this->responseQueue);
    }

    public function enableCrypto(): void
    {
        $this->cryptoEnabled = true;
        $this->events[] = 'enableCrypto';
    }

    public function close(): void
    {
        $this->closed = true;
    }

    /** @return list<string> */
    public function written(): array
    {
        return $this->written;
    }

    /**
     * Every write ('write ' and the data) and TLS upgrade ('enableCrypto'), in order.
     *
     * @return list<string>
     */
    public function events(): array
    {
        return $this->events;
    }

    public function cryptoWasEnabled(): bool
    {
        return $this->cryptoEnabled;
    }

    public function wasClosed(): bool
    {
        return $this->closed;
    }
}
