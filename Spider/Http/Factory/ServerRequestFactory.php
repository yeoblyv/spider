<?php

declare(strict_types=1);

namespace Spider\Http\Factory;

use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Message\UriInterface;
use Spider\Http\ClientIp;
use Spider\Http\Exception\BadRequestHttpException;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\UploadedFile;
use Spider\Http\Message\Uri;
use Spider\Http\TrustedProxies;
use Spider\Http\TrustedUpstream;

/**
 * Builds a {@see ServerRequest} either explicitly or from PHP's superglobals.
 */
final class ServerRequestFactory implements ServerRequestFactoryInterface
{
    private readonly TrustedProxies $trustedProxies;

    /**
     * @param TrustedProxies|null $trustedProxies Proxies whose X-Forwarded-For and X-Forwarded-Proto
     *                                            headers are believed; none by default, so those headers
     *                                            are ignored unless the direct peer is listed.
     */
    public function __construct(?TrustedProxies $trustedProxies = null)
    {
        $this->trustedProxies = $trustedProxies ?? TrustedProxies::none();
    }

    /**
     * @param UriInterface|string  $uri
     * @param array<string, mixed> $serverParams
     *
     * @throws \InvalidArgumentException When $method is not an RFC 9110 token, or $uri is not a valid URI.
     */
    public function createServerRequest(string $method, $uri, array $serverParams = []): ServerRequestInterface
    {
        return new ServerRequest($method, $uri instanceof UriInterface ? $uri : new Uri($uri), null, $serverParams);
    }

    /**
     * Build a request from $_SERVER, $_GET, $_POST, $_COOKIE, $_FILES and the
     * raw request body. This is the one place these superglobals are read.
     *
     * @throws BadRequestHttpException When the request target, Host header, method, a header value or an
     *                                 uploaded file entry is malformed.
     *
     * @since 1.0.0
     */
    public function fromGlobals(): ServerRequestInterface
    {
        return $this->fromArrays(
            $_SERVER,
            $_GET,
            $_POST,
            $_COOKIE,
            $_FILES,
            (new StreamFactory())->createStreamFromFile('php://input', 'rb'),
        );
    }

    /**
     * Build a request from explicit server parameters and request data, in
     * the shape PHP exposes them through its superglobals.
     *
     * Paths that start with '/' are kept as written: no dot-segment removal and
     * no merging of inner slashes. Only the URI's getPath() reduces leading
     * slashes to one. An absolute-form target ('http://host/path') supplies
     * the host. Any other target, a Host value that is not a valid host name
     * or IP literal with an optional port in 1..65535, a method that is not
     * an RFC 9110 token, and a header value with control characters are
     * rejected. SERVER_PROTOCOL ('HTTP/1.0', 'HTTP/2.0') sets the protocol
     * version; it stays '1.1' when the parameter is missing or malformed.
     *
     * @param array<string, mixed> $server     Server parameters, as in $_SERVER.
     * @param array<array-key, mixed> $query      Query parameters, as in $_GET.
     * @param array<array-key, mixed> $parsedBody Form fields, as in $_POST; used only for form-encoded POST requests.
     * @param array<array-key, mixed> $cookies    Cookies, as in $_COOKIE.
     * @param array<array-key, mixed> $files      Uploaded files, as in $_FILES.
     * @param StreamInterface|null $body       Raw request body; empty when omitted.
     *
     * @throws BadRequestHttpException When the request target, Host header, method, a header value or an
     *                                 uploaded file entry is malformed.
     *
     * @since 1.0.0
     */
    public function fromArrays(
        array $server,
        array $query = [],
        array $parsedBody = [],
        array $cookies = [],
        array $files = [],
        ?StreamInterface $body = null,
    ): ServerRequestInterface {
        $method = is_string($server['REQUEST_METHOD'] ?? null) ? $server['REQUEST_METHOD'] : 'GET';

        try {
            $request = new ServerRequest($method, $this->uriFromServerParams($server), $body, $server);
            $absoluteForm = $this->isAbsoluteForm($server);
            foreach ($this->headersFromServerParams($server) as $name => $value) {
                // An absolute-form target's authority is the host (RFC 9112
                // section 3.2.2): the Host field is ignored, and the Host
                // header the request took from the URI stays.
                if ($absoluteForm && $name === 'Host') {
                    continue;
                }
                $request = $request->withHeader($name, $value);
            }
            $uploadedFiles = $this->normalizeUploadedFiles($files);
        } catch (\InvalidArgumentException $e) {
            throw new BadRequestHttpException('Malformed request.', [], 0, $e);
        }

        $protocol = is_string($server['SERVER_PROTOCOL'] ?? null) ? $server['SERVER_PROTOCOL'] : '';
        if (preg_match('#^HTTP/(\d+(?:\.\d+)?)$#D', $protocol, $m) === 1) {
            $request = $request->withProtocolVersion($m[1]);
        }

        $request = $request
            ->withAttribute(ClientIp::ATTRIBUTE, $this->clientIp($server))
            ->withAttribute(TrustedUpstream::ATTRIBUTE, $this->fromTrustedProxy($server))
            ->withCookieParams($cookies)
            ->withQueryParams($query)
            ->withUploadedFiles($uploadedFiles);

        $contentType = $request->getHeaderLine('Content-Type');
        $isFormEncoded = str_contains($contentType, 'application/x-www-form-urlencoded')
            || str_contains($contentType, 'multipart/form-data');
        if ($method === 'POST' && $isFormEncoded) {
            $request = $request->withParsedBody($parsedBody);
        }

        return $request;
    }

    /**
     * https when the server says so (HTTPS on), or when a trusted proxy
     * forwarded the request with `X-Forwarded-Proto: https` (first value).
     *
     * @param array<string, mixed> $server
     */
    private function scheme(array $server): string
    {
        $https = $server['HTTPS'] ?? '';
        if (is_string($https) && $https !== '' && strtolower($https) !== 'off') {
            return 'https';
        }
        if ($this->fromTrustedProxy($server)) {
            $forwarded = is_string($server['HTTP_X_FORWARDED_PROTO'] ?? null) ? $server['HTTP_X_FORWARDED_PROTO'] : '';
            if (strtolower(trim(explode(',', $forwarded)[0])) === 'https') {
                return 'https';
            }
        }

        return 'http';
    }

    /**
     * The client address: the direct peer, or, when the peer is a trusted
     * proxy, the right-most X-Forwarded-For entry that is not itself a
     * trusted proxy (the left-most when all are). A header with any entry
     * that is not an IP address is ignored.
     *
     * @param array<string, mixed> $server
     */
    private function clientIp(array $server): string
    {
        $peer = is_string($server['REMOTE_ADDR'] ?? null) ? $server['REMOTE_ADDR'] : '';
        $peer = TrustedProxies::normalize($peer) ?? ($peer !== '' ? $peer : 'unknown');
        if (!$this->fromTrustedProxy($server)) {
            return $peer;
        }

        $header = is_string($server['HTTP_X_FORWARDED_FOR'] ?? null) ? $server['HTTP_X_FORWARDED_FOR'] : '';
        if (trim($header) === '') {
            return $peer;
        }
        $chain = [];
        foreach (explode(',', $header) as $entry) {
            $address = TrustedProxies::normalize($entry);
            if ($address === null) {
                return $peer;
            }
            $chain[] = $address;
        }
        for ($i = count($chain) - 1; $i >= 0; $i--) {
            if (!$this->trustedProxies->contains($chain[$i])) {
                return $chain[$i];
            }
        }

        return $chain[0];
    }

    /** @param array<string, mixed> $server */
    private function isAbsoluteForm(array $server): bool
    {
        $target = $server['REQUEST_URI'] ?? null;

        return is_string($target) && preg_match('#^https?://#i', $target) === 1;
    }

    /** @param array<string, mixed> $server */
    private function fromTrustedProxy(array $server): bool
    {
        $peer = $server['REMOTE_ADDR'] ?? null;

        return is_string($peer) && $this->trustedProxies->contains($peer);
    }

    /**
     * @param array<string, mixed> $server
     *
     * @throws BadRequestHttpException
     */
    private function uriFromServerParams(array $server): UriInterface
    {
        $scheme = $this->scheme($server);

        $target = is_string($server['REQUEST_URI'] ?? null) ? $server['REQUEST_URI'] : '/';
        $queryInTarget = '';
        $questionMark = strpos($target, '?');
        if ($questionMark !== false) {
            $queryInTarget = substr($target, $questionMark + 1);
            $target = substr($target, 0, $questionMark);
        }

        $hostValue = is_string($server['HTTP_HOST'] ?? null) ? $server['HTTP_HOST'] : '';
        $absoluteForm = false;
        if (str_starts_with($target, '/')) {
            $path = $target;
        } elseif (preg_match('#^https?://([^/?\#]*)(.*)$#iD', $target, $m) === 1) {
            // Absolute-form target (RFC 9112 section 3.2.2): its authority replaces Host.
            $hostValue = $m[1] !== '' ? $m[1] : throw new BadRequestHttpException('Malformed request target.');
            $path = $m[2] !== '' ? $m[2] : '/';
            $absoluteForm = true;
        } else {
            throw new BadRequestHttpException('Malformed request target.');
        }

        if ($hostValue === '') {
            $hostValue = is_string($server['SERVER_NAME'] ?? null) && $server['SERVER_NAME'] !== ''
                ? $server['SERVER_NAME']
                : 'localhost';
        }
        [$host, $port] = $this->parseHost($hostValue);
        // The port of an absolute-form authority is its own: without one, the
        // scheme's default applies, not the port the server listens on.
        if ($port === null && !$absoluteForm) {
            $serverPort = $server['SERVER_PORT'] ?? null;
            if ((is_int($serverPort) || (is_string($serverPort) && ctype_digit($serverPort)))
                && (int) $serverPort >= 1 && (int) $serverPort <= 65535) {
                $port = (int) $serverPort;
            }
        }

        $query = is_string($server['QUERY_STRING'] ?? null) ? $server['QUERY_STRING'] : $queryInTarget;

        // Strip the front controller's own directory so routing sees a path
        // relative to the application root when it lives in a subdirectory.
        // Only a PHP script is a front controller: under the built-in server
        // SCRIPT_NAME is the requested file for existing static files.
        $scriptName = is_string($server['SCRIPT_NAME'] ?? null) ? $server['SCRIPT_NAME'] : '';
        if (str_ends_with($scriptName, '.php')) {
            $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
            if ($basePath !== '' && $basePath !== '.' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
                $path = substr($path, strlen($basePath));
            }
        }
        if ($path === '') {
            $path = '/';
        }

        $uri = (new Uri())
            ->withScheme($scheme)
            ->withHost($host)
            ->withPath($path)
            ->withQuery($query);

        return $port !== null ? $uri->withPort($port) : $uri;
    }

    /**
     * Split a Host value into host and port. IPv6 literals keep their brackets.
     *
     * @return array{0: string, 1: int|null}
     *
     * @throws BadRequestHttpException When the value is not a host name or IP literal with an optional valid port.
     */
    private function parseHost(string $value): array
    {
        if (preg_match('/^\[([^\]]+)\](?::(\d*))?$/D', $value, $m) === 1) {
            if (filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
                throw new BadRequestHttpException('Malformed Host header.');
            }
            $host = '[' . $m[1] . ']';
            $portPart = $m[2] ?? '';
        } elseif (filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return ['[' . $value . ']', null];
        } elseif (preg_match('/^([A-Za-z0-9._-]+)(?::(\d*))?$/D', $value, $m) === 1) {
            $host = $m[1];
            $portPart = $m[2] ?? '';
        } else {
            throw new BadRequestHttpException('Malformed Host header.');
        }

        if ($portPart === '') {
            return [$host, null];
        }
        $port = (int) $portPart;
        if (strlen($portPart) > 5 || $port < 1 || $port > 65535) {
            throw new BadRequestHttpException('Malformed Host header.');
        }

        return [$host, $port];
    }

    /**
     * @param array<string, mixed> $server
     * @return array<string, string>
     */
    private function headersFromServerParams(array $server): array
    {
        $headers = [];
        foreach ($server as $key => $value) {
            if (!is_string($key) || !is_string($value)) {
                continue;
            }

            if (str_starts_with($key, 'HTTP_')) {
                $headers[$this->headerNameFromServerKey(substr($key, 5))] = $value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH', 'CONTENT_MD5'], true)) {
                $headers[$this->headerNameFromServerKey($key)] = $value;
            }
        }

        // Apache with PHP-FPM drops Authorization unless a rewrite rule copies
        // it; the copy arrives as REDIRECT_HTTP_AUTHORIZATION. Basic and Digest
        // credentials may also arrive only as PHP_AUTH_* parameters.
        if (!isset($headers['Authorization'])) {
            $redirected = $server['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
            $user = $server['PHP_AUTH_USER'] ?? null;
            $digest = $server['PHP_AUTH_DIGEST'] ?? null;
            if (is_string($redirected) && $redirected !== '') {
                $headers['Authorization'] = $redirected;
            } elseif (is_string($user)) {
                $password = is_string($server['PHP_AUTH_PW'] ?? null) ? $server['PHP_AUTH_PW'] : '';
                $headers['Authorization'] = 'Basic ' . base64_encode($user . ':' . $password);
            } elseif (is_string($digest) && $digest !== '') {
                $headers['Authorization'] = 'Digest ' . $digest;
            }
        }

        return $headers;
    }

    private function headerNameFromServerKey(string $key): string
    {
        return str_replace('_', '-', ucwords(strtolower($key), '_'));
    }

    /**
     * Recursively normalize $_FILES — which mixes "array of structures" (one
     * file input) and "structure of arrays" (an array-named file input) — into
     * a tree of {@see UploadedFileInterface} instances, per the ServerRequestInterface contract.
     *
     * @param array<string, mixed> $files
     * @return array<string, mixed>
     */
    private function normalizeUploadedFiles(array $files): array
    {
        $normalized = [];
        foreach ($files as $key => $value) {
            if ($value instanceof UploadedFileInterface) {
                $normalized[$key] = $value;
            } elseif (is_array($value) && isset($value['tmp_name'])) {
                $normalized[$key] = is_array($value['tmp_name'])
                    ? $this->normalizeNestedUploadSpec($value)
                    : $this->fileFromSpec($value);
            } elseif (is_array($value)) {
                $normalized[$key] = $this->normalizeUploadedFiles($value);
            }
        }
        return $normalized;
    }

    /**
     * @param array{tmp_name: mixed, size?: mixed, error?: mixed, name?: mixed, type?: mixed} $spec
     * @return array<int|string, mixed>
     */
    private function normalizeNestedUploadSpec(array $spec): array
    {
        $normalized = [];
        foreach (array_keys((array)$spec['tmp_name']) as $key) {
            $leaf = [
                'tmp_name' => $spec['tmp_name'][$key],
                'size' => $spec['size'][$key] ?? null,
                'error' => $spec['error'][$key] ?? UPLOAD_ERR_OK,
                'name' => $spec['name'][$key] ?? null,
                'type' => $spec['type'][$key] ?? null,
            ];
            $normalized[$key] = is_array($leaf['tmp_name'])
                ? $this->normalizeNestedUploadSpec($leaf)
                : $this->fileFromSpec($leaf);
        }
        return $normalized;
    }

    /** @param array{tmp_name: mixed, size?: mixed, error?: mixed, name?: mixed, type?: mixed} $spec */
    private function fileFromSpec(array $spec): UploadedFile
    {
        return new UploadedFile(
            (string)$spec['tmp_name'],
            isset($spec['size']) ? (int)$spec['size'] : null,
            isset($spec['error']) ? (int)$spec['error'] : UPLOAD_ERR_OK,
            isset($spec['name']) ? (string)$spec['name'] : null,
            isset($spec['type']) ? (string)$spec['type'] : null,
        );
    }
}
