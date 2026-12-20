<?php

declare(strict_types=1);

namespace Spider\Http\Message;

use Psr\Http\Message\UriInterface;

/**
 * PSR-7 URI value object (RFC 3986).
 *
 * Percent-encoding is applied to user info, path, query and fragment on
 * construction and on every with*() call so an instance is always safe to
 * re-emit with __toString(); an already-percent-encoded sequence is never
 * re-encoded. The scheme and host are validated instead: a value that is not
 * an RFC 3986 scheme, reg-name or bracketed IPv6 literal is rejected.
 */
final class Uri implements UriInterface
{
    /** @var array<string, int> Ports considered "standard" for their scheme, per getPort()'s contract. */
    private const STANDARD_PORTS = ['http' => 80, 'https' => 443];

    private const UNRESERVED = 'A-Za-z0-9_\-\.~';
    private const SUB_DELIMS = '!\$&\'\(\)\*\+,;=';
    private const SCHEME = '/^[a-z][a-z0-9+.\-]*$/D';

    private string $scheme = '';
    private string $userInfo = '';
    private string $host = '';
    private ?int $port = null;
    private string $path = '';
    private string $query = '';
    private string $fragment = '';

    /**
     * @throws \InvalidArgumentException When $uri cannot be parsed, or its scheme, host or port is invalid.
     */
    public function __construct(string $uri = '')
    {
        if ($uri === '') {
            return;
        }

        $parts = parse_url($uri);
        if ($parts === false) {
            throw new \InvalidArgumentException("Unable to parse URI: \"{$uri}\"");
        }

        $this->scheme = $this->filterScheme($parts['scheme'] ?? '');
        $this->host = $this->filterHost($parts['host'] ?? '');
        $this->port = $this->filterPort($parts['port'] ?? null);
        $this->path = $this->filterPath($parts['path'] ?? '');
        $this->query = $this->filterQueryOrFragment($parts['query'] ?? '');
        $this->fragment = $this->filterQueryOrFragment($parts['fragment'] ?? '');

        if (isset($parts['user'])) {
            $this->userInfo = $this->filterUserInfo($parts['user'], $parts['pass'] ?? null);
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

    /**
     * The path, with leading slashes reduced to one: a path such as
     * '//evil.example/x' used on its own (in a redirect, for example) would
     * otherwise read as a network-path reference to another host. The string
     * form keeps the path as given when the URI has an authority.
     */
    public function getPath(): string
    {
        if (str_starts_with($this->path, '//')) {
            return '/' . ltrim($this->path, '/');
        }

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

    /**
     * @throws \InvalidArgumentException When $scheme is neither empty nor an RFC 3986 scheme
     *                                   (a letter followed by letters, digits, '+', '-' or '.').
     */
    public function withScheme(string $scheme): UriInterface
    {
        $scheme = $this->filterScheme($scheme);
        $clone = clone $this;
        $clone->scheme = $scheme;
        $clone->port = $clone->filterPort($clone->port);
        return $clone;
    }

    /**
     * Characters outside unreserved and sub-delims (and ':' in the password)
     * are percent-encoded; existing percent-encoded sequences are kept.
     */
    public function withUserInfo(string $user, ?string $password = null): UriInterface
    {
        $clone = clone $this;
        $clone->userInfo = $clone->filterUserInfo($user, $password);
        return $clone;
    }

    /**
     * @throws \InvalidArgumentException When $host is neither empty, a bracketed IPv6 literal, nor a
     *                                   reg-name of unreserved, sub-delims and percent-encoded characters.
     */
    public function withHost(string $host): UriInterface
    {
        $host = $this->filterHost($host);
        $clone = clone $this;
        $clone->host = $host;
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

    /** @throws \InvalidArgumentException */
    private function filterScheme(string $scheme): string
    {
        $scheme = strtolower($scheme);
        if ($scheme !== '' && preg_match(self::SCHEME, $scheme) !== 1) {
            throw new \InvalidArgumentException('Invalid URI scheme: it must start with a letter followed by letters, digits, "+", "-" or ".".');
        }

        return $scheme;
    }

    /** @throws \InvalidArgumentException */
    private function filterHost(string $host): string
    {
        if ($host === '') {
            return '';
        }

        if (str_starts_with($host, '[')) {
            $valid = str_ends_with($host, ']')
                && filter_var(substr($host, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        } else {
            $valid = preg_match('/^(?:[' . self::UNRESERVED . self::SUB_DELIMS . ']|%[A-Fa-f0-9]{2})+$/D', $host) === 1;
        }
        if (!$valid) {
            throw new \InvalidArgumentException('Invalid URI host: expected a host name, an IPv4 address or a bracketed IPv6 address.');
        }

        return strtolower($host);
    }

    private function filterUserInfo(string $user, ?string $password): string
    {
        $userInfo = $this->encode($user, self::UNRESERVED . self::SUB_DELIMS);
        if ($password !== null && $password !== '') {
            $userInfo .= ':' . $this->encode($password, self::UNRESERVED . self::SUB_DELIMS . ':');
        }

        return $userInfo;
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
