<?php

declare(strict_types=1);

namespace Spider\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

interface StaticFileServerInterface
{
    /** Attempt to serve the file $request's path resolves to inside $baseDir; null if nothing matches. */
    public function serve(string $baseDir, ServerRequestInterface $request): ?ResponseInterface;
}
