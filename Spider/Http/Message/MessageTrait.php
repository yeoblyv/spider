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

    /** @param string|string[] $value */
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

    /** @param string|string[] $value */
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

    /** @throws \InvalidArgumentException When $name is not a valid RFC 7230 header field-name. */
    private function assertValidName(string $name): void
    {
        if (preg_match('/^[!#$%&\'*+\-.^_`|~0-9A-Za-z]+$/', $name) !== 1) {
            throw new \InvalidArgumentException("Invalid header name: \"{$name}\"");
        }
    }

    /**
     * @param string|string[] $value
     * @return string[]
     * @throws \InvalidArgumentException When a value is not a string, or contains CR/LF/NUL.
     */
    private function normalizeHeaderValue(string|array $value): array
    {
        $values = is_array($value) ? array_values($value) : [$value];
        if ($values === []) {
            throw new \InvalidArgumentException('Header value must not be an empty array.');
        }

        foreach ($values as $v) {
            if (!is_string($v)) {
                throw new \InvalidArgumentException('Header values must be strings.');
            }
            if (preg_match('/[\r\n\0]/', $v) === 1) {
                throw new \InvalidArgumentException('Header value must not contain CR, LF, or NUL bytes.');
            }
        }

        return $values;
    }
}
