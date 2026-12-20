<?php

declare(strict_types=1);

namespace Spider\Filesystem\Http;

/**
 * A raw HTTP response — just enough for {@see \Spider\Filesystem\S3\S3Filesystem} to interpret an S3-compatible endpoint's reply.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final readonly class HttpResponse
{
    /** @param array<string, string> $headers Lower-cased header names. */
    public function __construct(
        public int $statusCode,
        public array $headers,
        public string $body,
    ) {
    }
}
