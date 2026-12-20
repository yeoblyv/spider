<?php

declare(strict_types=1);

namespace Spider\Security\Token;

use Spider\Security\Auth\Identity;

/**
 * Opaque tokens, hashed at rest (docs/auth-toolkit-spec.md §5, §9). Beyond the
 * spec's illustrative sketch, {@see rotate()} and {@see revokeFamily()} exist
 * to satisfy §5's explicit requirement for refresh-token rotation with reuse
 * detection, which the sketch's minimal interface doesn't show a method for.
 */
interface TokenServiceInterface
{
    /**
     * Issues a new token, starting a fresh family. Only `$plaintext` is
     * returned — never persisted — and must be shown to the caller now; it
     * cannot be recovered later.
     *
     * @param list<string> $scopes
     */
    public function issue(Identity $who, array $scopes = [], int $ttl = 3600, TokenKind $kind = TokenKind::Access): IssuedToken;

    /** Looks up by HMAC hash; null if not found, expired, or revoked. */
    public function resolve(string $plaintext): ?TokenClaims;

    /** Immediate: revokes a single token by its public id. */
    public function revoke(string $tokenId): void;

    /** Immediate: revokes every token descended from the same original issuance. */
    public function revokeFamily(string $family): void;

    /**
     * Consumes a refresh token and issues its replacement in the same family.
     * A refresh token is single-use: presenting one that was already rotated
     * revokes its entire family and throws, since that can only mean the
     * token chain has been compromised.
     *
     * @throws TokenReuseException When $plaintextRefreshToken was already rotated once.
     * @throws InvalidTokenException When it is unknown or not a refresh token.
     * @throws ExpiredTokenException When it has expired.
     */
    public function rotate(string $plaintextRefreshToken, int $ttl = 3600): IssuedToken;

    /**
     * Logs $who out everywhere: revokes every token of the subject, access
     * and refresh tokens alike.
     *
     * @return int The number of tokens revoked.
     *
     * @since 1.0.0
     */
    public function revokeAllFor(Identity $who): int;

    /**
     * The tokens of $who that are still usable, neither revoked nor expired,
     * the latest expiry first. Claims only: plaintexts and hashes are never
     * returned.
     *
     * @return list<TokenClaims>
     *
     * @since 1.0.0
     */
    public function listFor(Identity $who): array;

    /**
     * Deletes the tokens that expired, or were revoked, before $before. A
     * purged refresh token is simply unknown: presenting it again is still
     * refused, but no longer detected as reuse, so keep $before at least one
     * refresh-token lifetime in the past.
     *
     * @return int The number of tokens deleted.
     *
     * @since 1.0.0
     */
    public function purge(\DateTimeImmutable $before): int;
}
