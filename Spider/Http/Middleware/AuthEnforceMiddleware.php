<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;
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

    /**
     * @param string[] $except Path patterns that remain public.
     */
    public function __construct(AuthInterface $auth, array $except, string $redirectTo = '/login')
    {
        $this->auth = $auth;
        $this->except = $except;
        $this->redirectTo = $redirectTo;
    }

    public function handle(RequestInterface $req, ResponseInterface $res, callable $next): ResponseInterface
    {
        $path = rtrim($req->getPath(), '/') ?: '/';
        if (!PathPattern::any($this->except, $path) && !$this->auth->check()) {
            $res->redirect($this->redirectTo, 302);
            return $res;
        }
        return $next($req, $res);
    }
}
