<?php

declare(strict_types=1);

namespace Spider\Security\Crypto;

/**
 * A single facade over the framework's libsodium-backed primitives — no
 * cryptographic algorithm is implemented outside this module (docs/auth-toolkit-spec.md §0, §7).
 */
interface CryptoInterface
{
    /** Authenticated encryption (XChaCha20-Poly1305). $context binds the ciphertext to its usage (e.g. a table/column name) without being secret. */
    public function encrypt(string $plaintext, string $context = ''): string;

    /** @throws CryptoException When $ciphertext is malformed or authentication fails (wrong key, context, or tampering). */
    public function decrypt(string $ciphertext, string $context = ''): string;

    /** Detached Ed25519 signature over $message, encoded together with the signing key's version. */
    public function sign(string $message): string;

    public function verify(string $message, string $signature): bool;

    /** HMAC-SHA-256 of $message under the current key. Compare results with {@see hmacVerify()}, never `===`. */
    public function hmac(string $message): string;

    /** Constant-time comparison of an HMAC produced by {@see hmac()} against an expected value. */
    public function hmacVerify(string $message, string $expectedHmac): bool;
}
