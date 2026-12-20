<?php

declare(strict_types=1);

namespace Spider\Http\Message;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

final class ServerRequest implements ServerRequestInterface
{
    use MessageTrait;

    private string $method;
    private UriInterface $uri;
    private ?string $requestTarget = null;
    /** @var array<string, mixed> */
    private array $serverParams;
    /** @var array<string, mixed> */
    private array $cookieParams = [];
    /** @var array<string, mixed> */
    private array $queryParams = [];
    /** @var array<string, mixed> */
    private array $uploadedFiles = [];
    /** @var array<string, mixed>|object|null */
    private array|object|null $parsedBody = null;
    /** @var array<string, mixed> */
    private array $attributes = [];

    /**
     * When $uri has a host, the request starts with a Host header built from
     * it (host, plus ':port' for a non-standard port).
     *
     * @param array<string, mixed> $serverParams
     *
     * @throws \InvalidArgumentException When $method is not an RFC 9110 token, or the URI's host
     *                                   cannot be used as a Host header value.
     */
    public function __construct(string $method, UriInterface $uri, ?StreamInterface $body = null, array $serverParams = [])
    {
        $this->assertValidMethod($method);
        $this->method = $method;
        $this->uri = $uri;
        $this->body = $body ?? Stream::fromString();
        $this->serverParams = $serverParams;

        if ($uri->getHost() !== '') {
            $this->headerNames['host'] = 'Host';
            $this->headers['host'] = $this->normalizeHeaderValue(self::hostHeader($uri));
        }
    }

    public function getRequestTarget(): string
    {
        if ($this->requestTarget !== null) {
            return $this->requestTarget;
        }

        $target = $this->uri->getPath();
        if ($target === '') {
            $target = '/';
        }
        if ($this->uri->getQuery() !== '') {
            $target .= '?' . $this->uri->getQuery();
        }
        return $target;
    }

    public function withRequestTarget(string $requestTarget): RequestInterface
    {
        if (preg_match('/\s/', $requestTarget) === 1) {
            throw new \InvalidArgumentException('Request target must not contain whitespace.');
        }

        $clone = clone $this;
        $clone->requestTarget = $requestTarget;
        return $clone;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    /** @throws \InvalidArgumentException When $method is not an RFC 9110 token. */
    public function withMethod(string $method): RequestInterface
    {
        $this->assertValidMethod($method);
        $clone = clone $this;
        $clone->method = $method;
        return $clone;
    }

    public function getUri(): UriInterface
    {
        return $this->uri;
    }

    /**
     * Unless the host is preserved, a URI with a host replaces the Host
     * header and moves it to the front.
     *
     * @throws \InvalidArgumentException When the URI's host cannot be used as a Host header value.
     */
    public function withUri(UriInterface $uri, bool $preserveHost = false): RequestInterface
    {
        $clone = clone $this;
        $clone->uri = $uri;

        if (($preserveHost && $clone->hasHeader('Host')) || $uri->getHost() === '') {
            return $clone;
        }

        $host = $this->normalizeHeaderValue(self::hostHeader($uri));
        unset($clone->headers['host'], $clone->headerNames['host']);
        $clone->headers = ['host' => $host] + $clone->headers;
        $clone->headerNames = ['host' => 'Host'] + $clone->headerNames;
        return $clone;
    }

    /** @return array<string, mixed> */
    public function getServerParams(): array
    {
        return $this->serverParams;
    }

    /** @return array<string, mixed> */
    public function getCookieParams(): array
    {
        return $this->cookieParams;
    }

    /** @param array<string, mixed> $cookies */
    public function withCookieParams(array $cookies): ServerRequestInterface
    {
        $clone = clone $this;
        $clone->cookieParams = $cookies;
        return $clone;
    }

    /** @return array<string, mixed> */
    public function getQueryParams(): array
    {
        return $this->queryParams;
    }

    /** @param array<string, mixed> $query */
    public function withQueryParams(array $query): ServerRequestInterface
    {
        $clone = clone $this;
        $clone->queryParams = $query;
        return $clone;
    }

    /** @return array<string, mixed> */
    public function getUploadedFiles(): array
    {
        return $this->uploadedFiles;
    }

    /** @param array<string, mixed> $uploadedFiles */
    public function withUploadedFiles(array $uploadedFiles): ServerRequestInterface
    {
        $clone = clone $this;
        $clone->uploadedFiles = $uploadedFiles;
        return $clone;
    }

    /** @return array<string, mixed>|object|null */
    public function getParsedBody(): array|object|null
    {
        return $this->parsedBody;
    }

    /** @param array<string,mixed>|object|null $data */
    public function withParsedBody($data): ServerRequestInterface
    {
        if ($data !== null && !is_array($data) && !is_object($data)) {
            throw new \InvalidArgumentException('Parsed body must be an array, an object, or null.');
        }

        $clone = clone $this;
        $clone->parsedBody = $data;
        return $clone;
    }

    /** @return array<string, mixed> */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /** An attribute set to null is returned as null, not replaced by $default. */
    public function getAttribute(string $name, $default = null): mixed
    {
        return array_key_exists($name, $this->attributes) ? $this->attributes[$name] : $default;
    }

    public function withAttribute(string $name, $value): ServerRequestInterface
    {
        $clone = clone $this;
        $clone->attributes[$name] = $value;
        return $clone;
    }

    public function withoutAttribute(string $name): ServerRequestInterface
    {
        $clone = clone $this;
        unset($clone->attributes[$name]);
        return $clone;
    }

    /** @throws \InvalidArgumentException When $method is not a non-empty RFC 9110 token. */
    private function assertValidMethod(string $method): void
    {
        if (preg_match('/^[!#$%&\'*+\-.^_`|~0-9A-Za-z]+$/D', $method) !== 1) {
            throw new \InvalidArgumentException('HTTP method must be a non-empty RFC 9110 token.');
        }
    }

    private static function hostHeader(UriInterface $uri): string
    {
        $port = $uri->getPort();

        return $port === null ? $uri->getHost() : $uri->getHost() . ':' . $port;
    }
}
