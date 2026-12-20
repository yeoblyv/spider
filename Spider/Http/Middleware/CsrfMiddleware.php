<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Message\Response;
use Spider\Http\Message\Stream;
use Spider\Security\Csrf\CsrfTokenManager;

/**
 * Validates a CSRF token on state-changing requests.
 *
 * The token is read from the `_csrf` parsed-body field or the
 * `X-CSRF-Token` header. Paths matching an `$except` prefix mask (e.g.
 * '/api/public*') are skipped.
 *
 * The middleware never creates a token: a form creates it when it renders
 * one (see {@see CsrfTokenManager::token()}). A request that renders no form
 * and sends no token, such as a static file, a 404 or an API call, starts no
 * session.
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    /** @var string[] */
    private array $protectedMethods = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /** @var string[] */
    private array $except;

    /** @param string[] $except Prefix masks to exempt, e.g. '/api/public*'. */
    public function __construct(private readonly CsrfTokenManager $tokens, array $except = [])
    {
        $this->except = $except;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $method = strtoupper($request->getMethod());

        if (in_array($method, $this->protectedMethods, true)) {
            $path = $request->getUri()->getPath();
            foreach ($this->except as $mask) {
                $prefix = rtrim($mask, '*');
                if ($prefix !== '' && $this->startsWith($path, $prefix)) {
                    return $handler->handle($request);
                }
            }

            if (!$this->tokens->validate($this->tokenFrom($request))) {
                return (new Response(403))
                    ->withHeader('Content-Type', 'text/plain; charset=utf-8')
                    ->withBody(Stream::fromString('Forbidden: invalid CSRF token'));
            }
        }

        return $handler->handle($request);
    }

    private function tokenFrom(ServerRequestInterface $request): ?string
    {
        $body = $request->getParsedBody();
        if (is_array($body) && isset($body['_csrf']) && is_string($body['_csrf'])) {
            return $body['_csrf'];
        }

        $header = $request->getHeaderLine('X-CSRF-Token');
        return $header !== '' ? $header : null;
    }

    private function startsWith(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) === 0;
    }
}
