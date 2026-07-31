<?php

declare(strict_types=1);

namespace Tests\Fixtures\Http;

use Spider\Http\RequestInterface;

/** Minimal RequestInterface fake for tests that don't need real superglobals. */
final class FakeRequest implements RequestInterface
{
    public function __construct(
        private readonly string $method = 'GET',
        private readonly string $path = '/',
    ) {
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getQueryParams(): array
    {
        return [];
    }
}
