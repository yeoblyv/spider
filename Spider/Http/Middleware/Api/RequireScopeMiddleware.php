<?php

declare(strict_types=1);

namespace Spider\Http\Middleware\Api;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\ForbiddenHttpException;
use Spider\Http\Exception\UnauthorizedHttpException;
use Spider\Security\Token\TokenClaims;

/**
 * Requires every listed scope on the token that authenticated the request.
 * Runs after {@see ApiAuthMiddleware}, which attaches the token's claims.
 *
 * Without claims the request is unauthenticated (401). A missing scope is
 * 403 with `WWW-Authenticate: Bearer error="insufficient_scope", scope="..."`
 * (RFC 6750 section 3.1).
 *
 * @since 1.0.0
 */
final class RequireScopeMiddleware implements MiddlewareInterface
{
    /**
     * @param list<string> $scopes Scopes the token must all carry.
     * @param string $scheme Authentication scheme named in the WWW-Authenticate header.
     */
    public function __construct(
        private readonly array $scopes,
        private readonly string $scheme = 'Bearer',
    ) {
        foreach ($scopes as $scope) {
            // RFC 6750 scope-token characters, so the header value stays well formed.
            if (preg_match('/^[\x21\x23-\x5B\x5D-\x7E]+$/D', $scope) !== 1) {
                throw new \InvalidArgumentException("Invalid scope: \"{$scope}\"");
            }
        }
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $claims = $request->getAttribute(ApiAuthMiddleware::CLAIMS_ATTRIBUTE);
        if (!$claims instanceof TokenClaims) {
            throw new UnauthorizedHttpException('Authentication required.', ['WWW-Authenticate' => $this->scheme]);
        }

        foreach ($this->scopes as $scope) {
            if (!$claims->hasScope($scope)) {
                throw new ForbiddenHttpException('Insufficient scope.', [
                    'WWW-Authenticate' => sprintf('%s error="insufficient_scope", scope="%s"', $this->scheme, implode(' ', $this->scopes)),
                ]);
            }
        }

        return $handler->handle($request);
    }
}
