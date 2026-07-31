<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Security\Csp\Nonce;

/**
 * Adds baseline security response headers and, optionally, a Content-Security
 * -Policy carrying a per-request script nonce.
 */
final class SecurityHeadersMiddleware implements MiddlewareInterface
{
    private Nonce $nonce;
    private bool $enableCsp;
    private string $csp;

    public function __construct(
        Nonce $nonce,
        bool $enableCsp = true,
        string $csp = "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; base-uri 'self'; frame-ancestors 'self'"
    ) {
        $this->nonce = $nonce;
        $this->enableCsp = $enableCsp;
        $this->csp = $csp;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Generate the nonce before downstream template rendering so views can emit it.
        $nonce = $this->nonce->get();

        $response = $handler->handle($request)
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('X-Frame-Options', 'SAMEORIGIN')
            ->withHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        if ($this->enableCsp) {
            $response = $response->withHeader('Content-Security-Policy', $this->withScriptNonce($this->csp, $nonce));
        }

        return $response;
    }

    /**
     * Inject 'nonce-...' into the script-src directive, creating a safe default
     * directive if the policy does not declare one.
     */
    private function withScriptNonce(string $csp, string $nonce): string
    {
        $parts = array_filter(array_map('trim', explode(';', $csp)));
        $found = false;

        foreach ($parts as &$p) {
            if (stripos($p, 'script-src') === 0) {
                if (stripos($p, "'nonce-") === false) {
                    $p .= " 'nonce-{$nonce}'";
                }
                $found = true;
                break;
            }
        }
        unset($p);

        if (!$found) {
            $parts[] = "script-src 'self' 'nonce-{$nonce}'";
        }
        return implode('; ', $parts);
    }
}
