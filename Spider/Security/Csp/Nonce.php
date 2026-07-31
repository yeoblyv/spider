<?php

declare(strict_types=1);

namespace Spider\Security\Csp;

/**
 * Per-request CSP nonce, generated once and reused for the lifetime of the
 * request so headers and inline script tags reference the same value.
 */
final class Nonce
{
    private const KEY = '_csp_nonce';

    public static function get(): string
    {
        if (!isset($GLOBALS[self::KEY])) {
            // 128 bits of entropy, URL-safe base64 without padding.
            $GLOBALS[self::KEY] = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
        }
        return $GLOBALS[self::KEY];
    }
}
