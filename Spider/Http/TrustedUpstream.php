<?php

declare(strict_types=1);

namespace Spider\Http;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Whether a request reached the application through a proxy listed in
 * TRUSTED_PROXIES: the request attribute {@see self::ATTRIBUTE}, which
 * ServerRequestFactory sets. Headers that only an upstream should set,
 * such as X-Request-Id and traceparent, are honoured only then; a request
 * built any other way counts as untrusted.
 *
 * @since 1.0.0
 */
final class TrustedUpstream
{
    public const ATTRIBUTE = 'trusted_upstream';

    public static function of(ServerRequestInterface $request): bool
    {
        return $request->getAttribute(self::ATTRIBUTE) === true;
    }
}
