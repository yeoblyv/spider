<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Spider\Http\HttpMethod;
use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;
use Spider\Path\PathProvider;
use Spider\Util\PathPattern;

/**
 * Wraps HTML responses in the shared header/footer layout.
 * Streamed file responses and non-HTML content are left untouched.
 */
final class FrameMiddleware implements MiddlewareInterface
{
    private bool $enabled;
    private int $onlyMethods;
    /** @var string[] */
    private array $except;
    private PathProvider $paths;

    /** @param string[] $except */
    public function __construct(PathProvider $paths, bool $enabled = true, int $onlyMethods = HttpMethod::GET, array $except = [])
    {
        $this->paths = $paths;
        $this->enabled = $enabled;
        $this->onlyMethods = $onlyMethods;
        $this->except = $except;
    }

    public function handle(RequestInterface $req, ResponseInterface $res, callable $next): ResponseInterface
    {
        $method = strtoupper($req->getMethod());
        $mask = [
            'GET' => HttpMethod::GET,
            'POST' => HttpMethod::POST,
            'PUT' => HttpMethod::PUT,
            'DELETE' => HttpMethod::DELETE,
            'PATCH' => HttpMethod::PATCH,
        ][$method] ?? 0;

        $path = rtrim($req->getPath(), '/') ?: '/';
        $should = $this->enabled
            && (($this->onlyMethods & $mask) !== 0)
            && !PathPattern::any($this->except, $path);

        $resp = $next($req, $res);

        $ctype = $resp->getHeader('Content-Type') ?? '';
        if ($should && !$resp->isFileResponse() && stripos($ctype, 'text/html') === 0) {
            $header = $this->paths->getBasePath('public') . '/header.php';
            $footer = $this->paths->getBasePath('public') . '/footer.php';
            if (is_readable($header)) {
                $resp->render($header);
            }
            if (is_readable($footer)) {
                $resp->render($footer);
            }
        }
        return $resp;
    }
}
