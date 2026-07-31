<?php

declare(strict_types=1);

namespace Spider\Security\Crypto;

/**
 * Versioned, rotatable root key material.
 *
 * A KeyRing never generates or stores keys on disk itself — callers supply
 * raw key bytes sourced from the environment or a KMS/HSM (docs/auth-toolkit-spec.md §7).
 * Each version's root key is later expanded by {@see Crypto} into
 * purpose-specific subkeys via HKDF, so rotating one root key rotates every
 * derived purpose at once while old versions remain available to decrypt or
 * verify material issued before the rotation.
 */
final class KeyRing
{
    /** @var array<int, string> Key version => raw root key bytes. */
    private readonly array $keys;

    /**
     * @param array<int, string> $keys Key version => raw root key bytes (e.g. 32 random bytes,
     *                                  base64-decoded from configuration). Must contain $currentVersion.
     * @param int $currentVersion The version used for new encrypt/sign/hmac operations.
     */
    public function __construct(array $keys, private readonly int $currentVersion)
    {
        if ($keys === []) {
            throw new \InvalidArgumentException('KeyRing requires at least one key.');
        }
        if (!isset($keys[$currentVersion])) {
            throw new \InvalidArgumentException("Current key version {$currentVersion} is not present in the key set.");
        }

        $this->keys = $keys;
    }

    public function currentVersion(): int
    {
        return $this->currentVersion;
    }

    public function currentKey(): string
    {
        return $this->keys[$this->currentVersion];
    }

    /**
     * The root key for a specific (possibly retired-from-`current`, but still
     * present) version, needed to decrypt/verify material issued before a rotation.
     *
     * @throws \OutOfRangeException When $version has been fully removed from the ring.
     */
    public function key(int $version): string
    {
        if (!isset($this->keys[$version])) {
            throw new \OutOfRangeException("No key for version {$version} — it may have been retired.");
        }

        return $this->keys[$version];
    }

    public function has(int $version): bool
    {
        return isset($this->keys[$version]);
    }
}
