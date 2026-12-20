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
    /** Shortest accepted root key, in bytes. */
    public const MIN_KEY_BYTES = 32;

    /** @var array<int, string> Key version => raw root key bytes. */
    private readonly array $keys;

    /**
     * @param array<int, string> $keys Key version (1 or greater) => raw root key bytes, at least
     *                                  {@see self::MIN_KEY_BYTES} long. Must contain $currentVersion.
     * @param int $currentVersion The version used for new encrypt/sign/hmac operations.
     * @throws \InvalidArgumentException When the set is empty, a version is below 1, a key is too
     *                                   short, or $currentVersion is missing. Messages name versions,
     *                                   never key material.
     */
    public function __construct(#[\SensitiveParameter] array $keys, private readonly int $currentVersion)
    {
        if ($keys === []) {
            throw new \InvalidArgumentException('KeyRing requires at least one key.');
        }
        foreach ($keys as $version => $key) {
            if ($version < 1) {
                throw new \InvalidArgumentException("Key version {$version} is invalid; versions start at 1.");
            }
            if (strlen($key) < self::MIN_KEY_BYTES) {
                throw new \InvalidArgumentException(sprintf('Key version %d is shorter than %d bytes.', $version, self::MIN_KEY_BYTES));
            }
        }
        if (!isset($keys[$currentVersion])) {
            throw new \InvalidArgumentException("Current key version {$currentVersion} is not present in the key set.");
        }

        $this->keys = $keys;
    }

    /**
     * Every key version in the ring: the current one first, then the others
     * from newest to oldest by number.
     *
     * @return list<int>
     * @since 1.0.0
     */
    public function versions(): array
    {
        $others = array_values(array_filter(array_keys($this->keys), fn (int $v): bool => $v !== $this->currentVersion));
        rsort($others);

        return [$this->currentVersion, ...$others];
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
