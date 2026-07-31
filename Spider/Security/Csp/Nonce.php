<?php

declare(strict_types=1);

namespace Spider\Security\Csp;

/**
 * Per-request CSP nonce, generated once and reused for the lifetime of the
 * request so headers and inline script tags reference the same value.
 *
 * The value is memoized on the instance rather than in a global or static
 * variable: the container registers this class as a shared service, which is
 * what makes it "one nonce per request" (see ADR-0001,
 * docs/adr/0001-execution-model.md) without any global mutable state.
 */
final class Nonce
{
    private ?string $value = null;

    public function get(): string
    {
        if ($this->value === null) {
            // 128 bits of entropy, URL-safe base64 without padding.
            $this->value = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
        }
        return $this->value;
    }
}
