<?php

declare(strict_types=1);

namespace Spider\Http\Message;

use Psr\Http\Message\StreamInterface;

/**
 * Shared PSR-7 MessageInterface implementation (protocol version, headers,
 * body), used by both {@see Response} and {@see ServerRequest}.
 *
 * Header names and values are validated on every write: a header that could
 * carry a CR/LF is a request/response-splitting primitive, not a formatting
 * detail (the header-injection control from docs/security-and-api-spec.md).
 * Names must be RFC 9110 tokens; values may hold only HTAB, SP, visible ASCII
 * and obs-text bytes, and lose leading and trailing SP and HTAB.
 */
trait MessageTrait
{
    private string $protocolVersion = '1.1';
    /** @var array<string, string[]> Lowercased name => values. */
    private array $headers = [];
    /** @var array<string, string> Lowercased name => name as first set (preserves original case for output). */
    private array $headerNames = [];
    private StreamInterface $body;

    public function getProtocolVersion(): string
    {
        return $this->protocolVersion;
    }

    public function withProtocolVersion(string $version): static
    {
        $clone = clone $this;
        $clone->protocolVersion = $version;
        return $clone;
    }

    /** @return array<string, string[]> */
    public function getHeaders(): array
    {
        $result = [];
        foreach ($this->headers as $lower => $values) {
            $result[$this->headerNames[$lower]] = $values;
        }
        return $result;
    }

    public function hasHeader(string $name): bool
    {
        return isset($this->headers[strtolower($name)]);
    }

    /** @return string[] */
    public function getHeader(string $name): array
    {
        return $this->headers[strtolower($name)] ?? [];
    }

    public function getHeaderLine(string $name): string
    {
        return implode(', ', $this->getHeader($name));
    }

    /**
     * @param string|string[] $value
     *
     * @throws \InvalidArgumentException When $name is not a valid header name, or a value is not a
     *                                   string or contains a control character other than HTAB.
     */
    public function withHeader(string $name, $value): static
    {
        $this->assertValidName($name);
        $values = $this->normalizeHeaderValue($value);
        $lower = strtolower($name);

        $clone = clone $this;
        $clone->headerNames[$lower] = $name;
        $clone->headers[$lower] = $values;
        return $clone;
    }

    /**
     * @param string|string[] $value
     *
     * @throws \InvalidArgumentException When $name is not a valid header name, or a value is not a
     *                                   string or contains a control character other than HTAB.
     */
    public function withAddedHeader(string $name, $value): static
    {
        $this->assertValidName($name);
        $values = $this->normalizeHeaderValue($value);
        $lower = strtolower($name);

        $clone = clone $this;
        if (isset($clone->headers[$lower])) {
            $clone->headers[$lower] = array_merge($clone->headers[$lower], $values);
        } else {
            $clone->headerNames[$lower] = $name;
            $clone->headers[$lower] = $values;
        }
        return $clone;
    }

    public function withoutHeader(string $name): static
    {
        $lower = strtolower($name);
        if (!isset($this->headers[$lower])) {
            return clone $this;
        }

        $clone = clone $this;
        unset($clone->headers[$lower], $clone->headerNames[$lower]);
        return $clone;
    }

    public function getBody(): StreamInterface
    {
        return $this->body;
    }

    public function withBody(StreamInterface $body): static
    {
        $clone = clone $this;
        $clone->body = $body;
        return $clone;
    }

    /** @throws \InvalidArgumentException When $name is not a valid RFC 9110 field name (a token). */
    private function assertValidName(string $name): void
    {
        if (preg_match('/^[!#$%&\'*+\-.^_`|~0-9A-Za-z]+$/D', $name) !== 1) {
            throw new \InvalidArgumentException('Invalid header name: it must be a non-empty RFC 9110 token.');
        }
    }

    /**
     * Validate header values and trim optional whitespace around each one
     * (RFC 9110 section 5.5).
     *
     * @return list<string>
     *
     * @throws \InvalidArgumentException When $value is not a string or a non-empty array of strings, or a
     *                                   value contains a byte other than HTAB, SP, VCHAR or obs-text.
     */
    private function normalizeHeaderValue(mixed $value): array
    {
        if (!is_string($value) && !is_array($value)) {
            throw new \InvalidArgumentException('Header values must be strings.');
        }
        $values = is_array($value) ? array_values($value) : [$value];
        if ($values === []) {
            throw new \InvalidArgumentException('Header value must not be an empty array.');
        }

        $normalized = [];
        foreach ($values as $v) {
            if (!is_string($v)) {
                throw new \InvalidArgumentException('Header values must be strings.');
            }
            if (preg_match('/[^\x09\x20-\x7E\x80-\xFF]/', $v) === 1) {
                throw new \InvalidArgumentException('Header value must not contain control characters other than HTAB.');
            }
            $normalized[] = trim($v, " \t");
        }

        return $normalized;
    }
}
