<?php

declare(strict_types=1);

namespace Spider\Http;

interface StaticFileServerInterface
{
    /**
     * Attempt to serve $requestPath from $baseDir.
     *
     * @return bool True if a file or template was served, false otherwise.
     */
    public function serve(string $baseDir, string $requestPath, ResponseInterface $response): bool;
}
