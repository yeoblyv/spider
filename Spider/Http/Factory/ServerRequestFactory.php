<?php

declare(strict_types=1);

namespace Spider\Http\Factory;

use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Message\UriInterface;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\UploadedFile;
use Spider\Http\Message\Uri;

/**
 * Builds a {@see ServerRequest} either explicitly or from PHP's superglobals.
 */
final class ServerRequestFactory implements ServerRequestFactoryInterface
{
    /** @param array<string, mixed> $serverParams */
    public function createServerRequest(string $method, $uri, array $serverParams = []): ServerRequestInterface
    {
        return new ServerRequest($method, $uri instanceof UriInterface ? $uri : new Uri($uri), null, $serverParams);
    }

    /**
     * Build a request from $_SERVER, $_GET, $_POST, $_COOKIE, $_FILES, and
     * the raw request body — the one place these superglobals are read.
     */
    public function fromGlobals(): ServerRequestInterface
    {
        $server = $_SERVER;
        $method = is_string($server['REQUEST_METHOD'] ?? null) ? $server['REQUEST_METHOD'] : 'GET';
        $streamFactory = new StreamFactory();

        $request = new ServerRequest(
            $method,
            $this->uriFromServerParams($server),
            $streamFactory->createStreamFromFile('php://input', 'rb'),
            $server
        );

        foreach ($this->headersFromServerParams($server) as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        $request = $request
            ->withCookieParams($_COOKIE)
            ->withQueryParams($_GET)
            ->withUploadedFiles($this->normalizeUploadedFiles($_FILES));

        $contentType = $request->getHeaderLine('Content-Type');
        $isFormEncoded = str_contains($contentType, 'application/x-www-form-urlencoded')
            || str_contains($contentType, 'multipart/form-data');
        if ($method === 'POST' && $isFormEncoded) {
            $request = $request->withParsedBody($_POST);
        }

        return $request;
    }

    /** @param array<string, mixed> $server */
    private function uriFromServerParams(array $server): UriInterface
    {
        $https = $server['HTTPS'] ?? '';
        $scheme = ($https !== '' && $https !== 'off') || ($server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
            ? 'https'
            : 'http';

        $hostHeader = (string)($server['HTTP_HOST'] ?? $server['SERVER_NAME'] ?? 'localhost');
        $port = null;
        if (str_contains($hostHeader, ':')) {
            [$host, $portPart] = explode(':', $hostHeader, 2);
            $port = (int)$portPart;
        } else {
            $host = $hostHeader;
            if (isset($server['SERVER_PORT'])) {
                $port = (int)$server['SERVER_PORT'];
            }
        }

        $requestUri = (string)($server['REQUEST_URI'] ?? '/');
        $path = parse_url($requestUri, PHP_URL_PATH) ?? '/';
        $query = (string)($server['QUERY_STRING'] ?? (parse_url($requestUri, PHP_URL_QUERY) ?? ''));

        // Strip the front-controller's own base directory so routing sees a
        // path relative to the application root, even when it is installed
        // in a subdirectory rather than at the document root.
        $scriptName = (string)($server['SCRIPT_NAME'] ?? '');
        $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        if ($basePath !== '' && $basePath !== '/' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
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
