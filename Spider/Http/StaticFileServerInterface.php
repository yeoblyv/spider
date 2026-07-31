<?php

namespace Spider\Http;

interface StaticFileServerInterface
{
    /**
     * Attempt to serve $requestPath from $baseDir.
     *
     * @return bool True if a file or template was served, false otherwise.
     */
    public function serve(string $baseDir, string $requestPath, Response $response): bool;
}
