<?php

declare(strict_types=1);

namespace Spider\Filesystem\Http;

/**
 * The minimal HTTP client {@see \Spider\Filesystem\S3\S3Filesystem} needs —
 * kept as its own small interface (the same call made for
 * {@see \Spider\Redis\RedisClientInterface} and {@see \Spider\Mail\Smtp\SmtpConnectionInterface})
 * rather than depending on a PSR-18 client implementation, matching this
 * project's "no heavy dependency for what a raw transport can do" pattern.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
interface HttpClientInterface
{
    /**
     * @param array<string, string> $headers
     * @throws \RuntimeException When the request cannot be sent at all (DNS/connect failure) — a non-2xx response is not itself an error, see HttpResponse::$statusCode.
     */
    public function request(string $method, string $url, array $headers, string $body): HttpResponse;
}
