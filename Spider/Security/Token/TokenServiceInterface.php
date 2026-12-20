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
     * Issues a single token, starting a fresh family of its own. The
     * plaintext is returned, never persisted, and must be shown to the
     * caller now; it cannot be recovered later. Use it for standalone tokens
     * such as API keys. A login that hands out a refresh token uses
     * {@see issuePair()} instead, so its access token is revoked together
     * with the refresh token's family.
     *
     * @param list<string> $scopes
     */
    public function issue(Identity $who, array $scopes = [], int $ttl = 3600, TokenKind $kind = TokenKind::Access): IssuedToken;

    /**
     * Issues an access token and a refresh token in one new family, as a
     * login does. Both carry $scopes, and every {@see rotate()} of the
     * refresh token keeps them. If the refresh token is ever presented
     * again after it was rotated, the whole family is revoked, so the access
     * tokens issued with it stop working too.
     *
     * @param list<string> $scopes
     * @param int $accessTtl Lifetime of the access token, in seconds.
     * @param int $refreshTtl Lifetime of the refresh token, in seconds.
     *
     * @since 1.0.0
     */
    public function issuePair(Identity $who, array $scopes = [], int $accessTtl = 900, int $refreshTtl = 1209600): TokenPair;

    /** Looks up by HMAC hash; null if not found, expired, or revoked. */
    public function resolve(string $plaintext): ?TokenClaims;

    /** Immediate: revokes a single token by its public id. */
    public function revoke(string $tokenId): void;

    /**
     * Immediate: revokes every token descended from the same original
     * issuance, the access tokens of a {@see TokenPair} included.
     */
    public function revokeFamily(string $family): void;

    /**
     * Consumes a refresh token and issues a new access token and a new
     * refresh token in the same family, with the same scopes. Both lifetimes
     * count from now. Access tokens issued earlier in the family stay valid
     * until they expire.
     *
     * A refresh token is single-use: presenting one that was already rotated
     * revokes its entire family, access tokens included, and throws, since
     * that can only mean the token chain has been compromised.
     *
     * @param int $accessTtl Lifetime of the new access token, in seconds.
     * @param int $refreshTtl Lifetime of the new refresh token, in seconds.
     *
     * @throws TokenReuseException When $plaintextRefreshToken was already rotated once.
     * @throws InvalidTokenException When it is unknown or not a refresh token.
     * @throws ExpiredTokenException When it has expired.
     *
     * @since 1.0.0 Returns a TokenPair and takes both lifetimes.
     */
    public function rotate(string $plaintextRefreshToken, int $accessTtl = 900, int $refreshTtl = 1209600): TokenPair;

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
