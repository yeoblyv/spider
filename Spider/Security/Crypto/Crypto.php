<?php

declare(strict_types=1);

namespace Spider\Security\Crypto;

/**
 * libsodium-backed implementation of {@see CryptoInterface}. No cryptographic
 * algorithm is implemented here — only composition of standard primitives
 * (docs/auth-toolkit-spec.md §0's "no custom crypto" rule): XChaCha20-Poly1305
 * AEAD, Ed25519, and HMAC-SHA-256.
 *
 * Every operation derives a purpose-specific subkey from the KeyRing's
 * current root key via HKDF (RFC 5869) rather than using the root key
 * directly, so encryption, signing, and HMAC never share raw key material
 * even though they rotate together as one root key per version.
 */
final class Crypto implements CryptoInterface
{
    private const HKDF_ALGO = 'sha256';
    private const CONTEXT_AEAD = 'spider-aead-v1';
    private const CONTEXT_SIGN_SEED = 'spider-sign-seed-v1';
    private const CONTEXT_HMAC = 'spider-hmac-v1';

    public function __construct(private readonly KeyRing $keys)
    {
    }

    public function encrypt(string $plaintext, string $context = ''): string
    {
        $version = $this->keys->currentVersion();
        $key = $this->aeadKey($this->keys->currentKey());
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);

        $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plaintext, $context, $nonce, $key);
        sodium_memzero($key);

        return base64_encode(pack('N', $version) . $nonce . $ciphertext);
    }

    public function decrypt(string $ciphertext, string $context = ''): string
    {
        $raw = base64_decode($ciphertext, true);
        $minLength = 4 + SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
        if ($raw === false || strlen($raw) < $minLength) {
            throw new CryptoException('Malformed ciphertext.');
        }

        /** @var array{1: int} $unpacked */
        $unpacked = unpack('N', substr($raw, 0, 4));
        $version = $unpacked[1];
        $nonce = substr($raw, 4, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $body = substr($raw, $minLength);

        if (!$this->keys->has($version)) {
            throw new CryptoException("Decryption failed: no key for version {$version}.");
        }

        $key = $this->aeadKey($this->keys->key($version));
        $plaintext = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($body, $context, $nonce, $key);
        sodium_memzero($key);

        if ($plaintext === false) {
            throw new CryptoException('Decryption failed: invalid ciphertext, context, or key.');
        }

        return $plaintext;
    }

    public function sign(string $message): string
    {
        $version = $this->keys->currentVersion();
        $keypair = $this->signingKeypair($this->keys->currentKey());
        $secretKey = sodium_crypto_sign_secretkey($keypair);

        $signature = sodium_crypto_sign_detached($message, $secretKey);
        sodium_memzero($keypair);
        sodium_memzero($secretKey);

        return base64_encode(pack('N', $version) . $signature);
    }

    public function verify(string $message, string $signature): bool
    {
        $raw = base64_decode($signature, true);
        if ($raw === false || strlen($raw) < 4 + SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }

        /** @var array{1: int} $unpacked */
        $unpacked = unpack('N', substr($raw, 0, 4));
        $version = $unpacked[1];
        $sig = substr($raw, 4);

        if (!$this->keys->has($version)) {
            return false;
        }

        $keypair = $this->signingKeypair($this->keys->key($version));
        $publicKey = sodium_crypto_sign_publickey($keypair);
        sodium_memzero($keypair);

        return sodium_crypto_sign_verify_detached($sig, $message, $publicKey);
    }

    public function hmac(string $message): string
    {
        return $this->hmacWith($this->keys->currentVersion(), $message);
    }

    public function hmacCandidates(string $message): array
    {
        return array_map(fn (int $version): string => $this->hmacWith($version, $message), $this->keys->versions());
    }

    public function hmacVerify(string $message, string $expectedHmac): bool
    {
        if (preg_match('/^v([1-9][0-9]{0,9}):[0-9a-f]{64}$/D', $expectedHmac, $m) !== 1) {
            return false;
        }
        $version = (int)$m[1];
        if (!$this->keys->has($version)) {
            return false;
        }

        return hash_equals($expectedHmac, $this->hmacWith($version, $message));
    }

    /** `v<version>:<64 hex>` under the key with $version. */
    private function hmacWith(int $version, string $message): string
    {
        $key = $this->hmacKey($this->keys->key($version));
        $mac = hash_hmac(self::HKDF_ALGO, $message, $key);
        sodium_memzero($key);

        return 'v' . $version . ':' . $mac;
    }

    private function aeadKey(string $rootKey): string
    {
        return hash_hkdf(self::HKDF_ALGO, $rootKey, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES, self::CONTEXT_AEAD);
    }

    private function signingKeypair(string $rootKey): string
    {
        $seed = hash_hkdf(self::HKDF_ALGO, $rootKey, SODIUM_CRYPTO_SIGN_SEEDBYTES, self::CONTEXT_SIGN_SEED);
        $keypair = sodium_crypto_sign_seed_keypair($seed);
        sodium_memzero($seed);

        return $keypair;
    }

    private function hmacKey(string $rootKey): string
    {
        return hash_hkdf(self::HKDF_ALGO, $rootKey, 32, self::CONTEXT_HMAC);
    }
}
