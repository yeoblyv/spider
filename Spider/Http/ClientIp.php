<?php

declare(strict_types=1);

namespace Spider\Http;

use Psr\Http\Message\ServerRequestInterface;

/**
 * The address of the client a request came from: the request attribute
 * {@see self::ATTRIBUTE}, which ServerRequestFactory resolves through
 * {@see TrustedProxies}, or the direct peer (REMOTE_ADDR) when the
 * attribute is not set. Use it for rate limiting and login throttling.
 *
 * @since 1.0.0
 */
final class ClientIp
{
    public const ATTRIBUTE = 'client_ip';

    public static function of(ServerRequestInterface $request): string
    {
        $resolved = $request->getAttribute(self::ATTRIBUTE);
        if (is_string($resolved) && $resolved !== '') {
            return $resolved;
        }

        $peer = $request->getServerParams()['REMOTE_ADDR'] ?? null;

        return is_string($peer) && $peer !== '' ? $peer : 'unknown';
    }
}
