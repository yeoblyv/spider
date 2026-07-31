<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Message\Response;
use Spider\Security\AuthInterface;
use Spider\Util\PathPattern;

/**
 * Redirects unauthenticated requests to the login route, except for paths
 * matching one of the public patterns.
 */
final class AuthEnforceMiddleware implements MiddlewareInterface
{
    private AuthInterface $auth;
    /** @var string[] */
    private array $except;
    private string $redirectTo;

    /** @param string[] $except Path patterns that remain public. */
    public function __construct(AuthInterface $auth, array $except, string $redirectTo = '/login')
    {
        $this->auth = $auth;
        $this->except = $except;
        $this->redirectTo = $redirectTo;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = rtrim($request->getUri()->getPath(), '/') ?: '/';
        if (!PathPattern::any($this->except, $path) && !$this->auth->check()) {
            return (new Response(302))->withHeader('Location', $this->redirectTo);
        }
        return $handler->handle($request);
    }
}
