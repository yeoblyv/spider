<?php

declare(strict_types=1);

namespace Spider\Http;

/**
 * Read model for the incoming HTTP request.
 */
interface RequestInterface
{
    /** HTTP method (uppercase). */
    public function getMethod(): string;

    /** URI path without the query string. */
    public function getPath(): string;

    /** @return array<string, mixed> Query string parameters. */
    public function getQueryParams(): array;
}
