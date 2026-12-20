<?php

declare(strict_types=1);

namespace Spider\Http\Message;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

final class Response implements ResponseInterface
{
    use MessageTrait;

    /** @var array<int, string> Default reason phrases, RFC 7231 §6 / IANA registry. */
    private const REASON_PHRASES = [
        200 => 'OK',
        201 => 'Created',
        202 => 'Accepted',
        204 => 'No Content',
        301 => 'Moved Permanently',
        302 => 'Found',
        303 => 'See Other',
        304 => 'Not Modified',
        307 => 'Temporary Redirect',
        308 => 'Permanent Redirect',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        409 => 'Conflict',
        413 => 'Payload Too Large',
        422 => 'Unprocessable Entity',
        429 => 'Too Many Requests',
        500 => 'Internal Server Error',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
    ];

    private int $statusCode;
    private string $reasonPhrase;

    public function __construct(int $status = 200, ?StreamInterface $body = null)
    {
        $this->assertValidStatusCode($status);
        $this->statusCode = $status;
        $this->reasonPhrase = self::REASON_PHRASES[$status] ?? '';
        $this->body = $body ?? Stream::fromString();
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * An empty $reasonPhrase selects the standard phrase for $code, if any.
     *
     * @throws \InvalidArgumentException When $code is outside 100..599, or $reasonPhrase contains a
     *                                   byte other than HTAB, SP, VCHAR or obs-text (RFC 9112 reason-phrase).
     */
    public function withStatus(int $code, string $reasonPhrase = ''): ResponseInterface
    {
        $this->assertValidStatusCode($code);
        if (preg_match('/[^\x09\x20-\x7E\x80-\xFF]/', $reasonPhrase) === 1) {
            throw new \InvalidArgumentException('Reason phrase must not contain control characters other than HTAB.');
        }

        $clone = clone $this;
        $clone->statusCode = $code;
        $clone->reasonPhrase = $reasonPhrase !== '' ? $reasonPhrase : (self::REASON_PHRASES[$code] ?? '');
        return $clone;
    }

    public function getReasonPhrase(): string
    {
        return $this->reasonPhrase;
    }

    private function assertValidStatusCode(int $code): void
    {
        if ($code < 100 || $code > 599) {
            throw new \InvalidArgumentException("Invalid HTTP status code: {$code}. Must be between 100 and 599.");
        }
    }
}
