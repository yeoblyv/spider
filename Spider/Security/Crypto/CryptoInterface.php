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

    /**
     * HMAC-SHA-256 of $message under the current key, as `v<key version>:<64
     * lowercase hex>` (at most 76 characters), so a stored value records
     * which key made it. Compare results with {@see hmacVerify()}, never `===`.
     */
    public function hmac(string $message): string;

    /**
     * {@see hmac()} of $message under every key in the ring, current key
     * first, for looking up a value stored before a key rotation.
     *
     * @return list<string>
     * @since 1.0.0
     */
    public function hmacCandidates(string $message): array;

    /**
     * Constant-time check of a value produced by {@see hmac()}: recomputed
     * with the key version the value names. False when that version is no
     * longer in the ring or the value is not in the `v<n>:<hex>` format.
     */
    public function hmacVerify(string $message, string $expectedHmac): bool;
}
