<?php

declare(strict_types=1);

namespace Spider\Filesystem\S3;

use Psr\Clock\ClockInterface;
use Spider\Filesystem\FilesystemInterface;
use Spider\Filesystem\Http\HttpClientInterface;
use Spider\Filesystem\Http\HttpResponse;

/**
 * An S3-compatible {@see FilesystemInterface} (roadmap §5's "local + S3-compatible"),
 * signed with {@see SigV4Signer} instead of aws-sdk-php. Path-style requests
 * only (`{endpoint}/{bucket}/{key}`) — the simpler of S3's two addressing
 * styles and the one every self-hosted S3-compatible store (MinIO, Ceph,
 * etc.) supports; virtual-hosted-style (`{bucket}.{endpoint}/{key}`) is not
 * implemented.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class S3Filesystem implements FilesystemInterface
{
    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly SigV4Signer $signer,
        private readonly ClockInterface $clock,
        private readonly string $endpoint,
        private readonly string $bucket,
        private readonly string $publicBaseUrl = '',
    ) {
    }

    public function write(string $path, string $contents): void
    {
        $response = $this->send('PUT', $path, $contents);
        $this->assertSuccess($response, "write \"{$path}\"");
    }

    public function read(string $path): string
    {
        $response = $this->send('GET', $path, '');
        $this->assertSuccess($response, "read \"{$path}\"");

        return $response->body;
    }

    /**
     * True for a 2xx answer and false for 404. Any other status (403 for
     * missing permissions, 5xx) says nothing about the object, so it is
     * reported instead of being read as "missing".
     *
     * @throws \RuntimeException When the endpoint answers with a status other than 2xx or 404.
     */
    public function exists(string $path): bool
    {
        $response = $this->send('HEAD', $path, '');

        if ($response->statusCode === 404) {
            return false;
        }
        $this->assertSuccess($response, "check \"{$path}\"");

        return true;
    }

    public function delete(string $path): void
    {
        $response = $this->send('DELETE', $path, '');

        // S3 returns 204 whether or not the key existed — deleting an
        // already-absent object is not itself an error.
        if ($response->statusCode !== 204) {
            $this->assertSuccess($response, "delete \"{$path}\"");
        }
    }

    public function url(string $path): string
    {
        if ($this->publicBaseUrl !== '') {
            return rtrim($this->publicBaseUrl, '/') . '/' . ltrim($path, '/');
        }

        return rtrim($this->endpoint, '/') . '/' . $this->bucket . '/' . ltrim($path, '/');
    }

    private function send(string $method, string $path, string $body): HttpResponse
    {
        $key = ltrim($path, '/');
        $encodedKey = implode('/', array_map(rawurlencode(...), explode('/', $key)));
        $canonicalUri = "/{$this->bucket}/{$encodedKey}";

        $parsedEndpoint = parse_url(rtrim($this->endpoint, '/'));
        $scheme = $parsedEndpoint['scheme'] ?? 'https';
        $host = ($parsedEndpoint['host'] ?? '') . (isset($parsedEndpoint['port']) ? ':' . $parsedEndpoint['port'] : '');

        $headers = $this->signer->sign($method, $host, $canonicalUri, '', [], $body, $this->clock->now());

        return $this->http->request($method, "{$scheme}://{$host}{$canonicalUri}", $headers, $body);
    }

    private function assertSuccess(HttpResponse $response, string $action): void
    {
        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            throw new \RuntimeException("Failed to {$action}: HTTP {$response->statusCode}. {$response->body}");
        }
    }
}
