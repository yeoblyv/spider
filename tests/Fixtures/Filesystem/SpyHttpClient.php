<?php

declare(strict_types=1);

namespace Tests\Fixtures\Filesystem;

use Spider\Filesystem\Http\HttpClientInterface;
use Spider\Filesystem\Http\HttpResponse;

/** A scripted, in-memory stand-in for a real HTTP client, per docs/testing.md §4 — no real socket or network involved. */
final class SpyHttpClient implements HttpClientInterface
{
    /** @var list<HttpResponse> */
    private array $responseQueue;
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: string}> */
    private array $requests = [];

    /** @param list<HttpResponse> $responseQueue */
    public function __construct(array $responseQueue)
    {
        $this->responseQueue = $responseQueue;
    }

    public function request(string $method, string $url, array $headers, string $body): HttpResponse
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];

        if ($this->responseQueue === []) {
            throw new \RuntimeException('SpyHttpClient: no more scripted responses.');
        }

        return array_shift($this->responseQueue);
    }

    /** @return list<array{method: string, url: string, headers: array<string, string>, body: string}> */
    public function requests(): array
    {
        return $this->requests;
    }
}
