<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Mfa;

use Spider\Security\Crypto\CryptoInterface;

/**
 * Generates and verifies MFA recovery codes: a one-time fallback for when
 * the primary factor (e.g. a TOTP authenticator app) is unavailable.
 * Hashing goes through {@see CryptoInterface::hmac()} — the same primitive
 * {@see \Spider\Security\Token\TokenService} hashes opaque tokens with —
 * per auth-toolkit-spec.md A5's "recovery codes stored hashed": only
 * {@see RecoveryCode::$hash} is meant to be persisted, never the plaintext.
 * The hash names the key version that made it, so stored codes keep
 * verifying after an APP_KEY rotation while the old key stays in the ring.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class RecoveryCodeGenerator
{
    public function __construct(private readonly CryptoInterface $crypto)
    {
    }

    /** @return list<RecoveryCode> */
    public function generate(int $count = 10): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $plaintext = $this->newCode();
            $codes[] = new RecoveryCode($plaintext, $this->crypto->hmac($plaintext));
        }

        return $codes;
    }

    /**
     * The index of the first entry in $storedHashes matching $presentedCode,
     * or null if none does. A recovery code is single-use — the caller is
     * responsible for removing/marking the matched hash consumed.
     *
     * @param list<string> $storedHashes
     */
    public function verify(#[\SensitiveParameter] string $presentedCode, array $storedHashes): ?int
    {
        foreach ($storedHashes as $index => $hash) {
            if ($this->crypto->hmacVerify($presentedCode, $hash)) {
                return $index;
            }
        }

        return null;
    }

    private function newCode(): string
    {
        return implode('-', str_split(Base32::encode(random_bytes(10)), 4));
    }
}
