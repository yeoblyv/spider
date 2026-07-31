<?php

declare(strict_types=1);

namespace Spider\Http\Message;

use Psr\Http\Message\UriInterface;

/**
 * PSR-7 URI value object (RFC 3986).
 *
 * Percent-encoding is applied to path/query/fragment on construction and on
 * every with*() call so an instance is always safe to re-emit with
 * __toString(); an already-percent-encoded sequence is never re-encoded.
 */
final class Uri implements UriInterface
{
    /** @var array<string, int> Ports considered "standard" for their scheme, per getPort()'s contract. */
    private const STANDARD_PORTS = ['http' => 80, 'https' => 443];

    private const UNRESERVED = 'A-Za-z0-9_\-\.~';
    private const SUB_DELIMS = '!\$&\'\(\)\*\+,;=';

    private string $scheme = '';
    private string $userInfo = '';
    private string $host = '';
    private ?int $port = null;
    private string $path = '';
    private string $query = '';
    private string $fragment = '';

    public function __construct(string $uri = '')
    {
        if ($uri === '') {
            return;
        }

        $parts = parse_url($uri);
        if ($parts === false) {
            throw new \InvalidArgumentException("Unable to parse URI: \"{$uri}\"");
        }

        $this->scheme = isset($parts['scheme']) ? strtolower($parts['scheme']) : '';
        $this->host = isset($parts['host']) ? strtolower($parts['host']) : '';
        $this->port = $this->filterPort($parts['port'] ?? null);
        $this->path = $this->filterPath($parts['path'] ?? '');
        $this->query = $this->filterQueryOrFragment($parts['query'] ?? '');
        $this->fragment = $this->filterQueryOrFragment($parts['fragment'] ?? '');

        if (isset($parts['user'])) {
            $this->userInfo = $parts['user'] . (isset($parts['pass']) ? ':' . $parts['pass'] : '');
        }
    }

    public function getScheme(): string
    {
        return $this->scheme;
    }

    public function getAuthority(): string
    {
        if ($this->host === '') {
            return '';
        }

        $authority = $this->host;
        if ($this->userInfo !== '') {
            $authority = $this->userInfo . '@' . $authority;
        }
        if ($this->port !== null) {
            $authority .= ':' . $this->port;
        }
        return $authority;
    }

    public function getUserInfo(): string
    {
        return $this->userInfo;
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function getPort(): ?int
    {
        return $this->port;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getQuery(): string
    {
        return $this->query;
    }

    public function getFragment(): string
    {
        return $this->fragment;
    }

    public function withScheme(string $scheme): UriInterface
    {
        $scheme = strtolower($scheme);
        $clone = clone $this;
        $clone->scheme = $scheme;
        $clone->port = $clone->filterPort($clone->port);
        return $clone;
    }

    public function withUserInfo(string $user, ?string $password = null): UriInterface
    {
        $userInfo = $user;
        if ($password !== null && $password !== '') {
            $userInfo .= ':' . $password;
        }
        $clone = clone $this;
        $clone->userInfo = $userInfo;
        return $clone;
    }

    public function withHost(string $host): UriInterface
    {
        $clone = clone $this;
        $clone->host = strtolower($host);
        return $clone;
    }

    public function withPort(?int $port): UriInterface
    {
        $clone = clone $this;
        $clone->port = $clone->filterPort($port);
        return $clone;
    }

    public function withPath(string $path): UriInterface
    {
        $clone = clone $this;
        $clone->path = $clone->filterPath($path);
        return $clone;
    }

    public function withQuery(string $query): UriInterface
    {
        $clone = clone $this;
        $clone->query = $clone->filterQueryOrFragment($query);
        return $clone;
    }

    public function withFragment(string $fragment): UriInterface
    {
        $clone = clone $this;
        $clone->fragment = $clone->filterQueryOrFragment($fragment);
        return $clone;
    }

    public function __toString(): string
    {
        $uri = '';

        if ($this->scheme !== '') {
            $uri .= $this->scheme . ':';
        }

        $authority = $this->getAuthority();
        if ($authority !== '' || $this->scheme === 'file') {
            $uri .= '//' . $authority;
        }

        $path = $this->path;
        if ($path !== '' && $path[0] !== '/' && $authority !== '') {
            // Rootless path with an authority present would otherwise be ambiguous.
            $path = '/' . $path;
        } elseif ($authority === '' && str_starts_with($path, '//')) {
            // No authority: collapse a leading "//" so it can't be mistaken for one.
            $path = '/' . ltrim($path, '/');
        }
        $uri .= $path;

        if ($this->query !== '') {
            $uri .= '?' . $this->query;
        }
        if ($this->fragment !== '') {
            $uri .= '#' . $this->fragment;
        }

        return $uri;
    }

    private function filterPort(?int $port): ?int
    {
        if ($port === null) {
            return null;
        }
        if ($port < 1 || $port > 65535) {
            throw new \InvalidArgumentException("Invalid port: {$port}. Must be between 1 and 65535.");
        }
        return (self::STANDARD_PORTS[$this->scheme] ?? null) === $port ? null : $port;
    }

    private function filterPath(string $path): string
    {
        return $this->encode($path, self::UNRESERVED . self::SUB_DELIMS . ':@\/');
    }

    private function filterQueryOrFragment(string $value): string
    {
        return $this->encode($value, self::UNRESERVED . self::SUB_DELIMS . ':@\/\?');
    }

    private function encode(string $value, string $safeChars): string
    {
        if ($value === '') {
            return '';
        }

        $result = preg_replace_callback(
            '/(?:[^' . $safeChars . '%]+|%(?![A-Fa-f0-9]{2}))/',
            static fn (array $m): string => rawurlencode($m[0]),
            $value
        );

        return $result ?? $value;
    }
}
