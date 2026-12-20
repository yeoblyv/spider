<?php

declare(strict_types=1);

namespace Spider\Http\Middleware\Api;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\UnauthorizedHttpException;
use Spider\Security\Auth\GuardInterface;
use Spider\Security\Auth\TokenGuardInterface;

/**
 * Requires an authenticated Identity from a token guard (bearer or
 * api-key — anything implementing GuardInterface), attaching it to the
 * request as an attribute for downstream handlers and Policy checks.
 * Returns 401 with WWW-Authenticate on failure; the message is identical
 * whether a token was missing, malformed, expired, or revoked
 * (docs/security-and-api-spec.md §I.3's "MUST NOT reveal whether a token exists").
 *
 * With a {@see TokenGuardInterface}, the token's claims are attached too, as
 * {@see self::CLAIMS_ATTRIBUTE}, for {@see RequireScopeMiddleware}.
 *
 * A response to an authenticated request carries `Cache-Control: no-store`
 * unless the handler set its own Cache-Control, so neither a shared cache
 * nor the client keeps data meant for one caller. Error responses already
 * carry it through {@see \Spider\Http\ProblemDetails}.
 */
final class ApiAuthMiddleware implements MiddlewareInterface
{
    public const IDENTITY_ATTRIBUTE = 'identity';

    /** @since 1.0.0 */
    public const CLAIMS_ATTRIBUTE = 'auth.claims';

    public function __construct(
        private readonly GuardInterface $guard,
        private readonly string $scheme = 'Bearer',
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $identity = $this->guard->user();
        if ($identity === null) {
            throw new UnauthorizedHttpException('Authentication required.', ['WWW-Authenticate' => $this->scheme]);
        }

        $request = $request->withAttribute(self::IDENTITY_ATTRIBUTE, $identity);
        if ($this->guard instanceof TokenGuardInterface) {
            $claims = $this->guard->claims();
            if ($claims !== null) {
                $request = $request->withAttribute(self::CLAIMS_ATTRIBUTE, $claims);
            }
        }

        $response = $handler->handle($request);

        return $response->hasHeader('Cache-Control') ? $response : $response->withHeader('Cache-Control', 'no-store');
    }
}
