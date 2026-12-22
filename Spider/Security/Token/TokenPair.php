<?php

declare(strict_types=1);

namespace Spider\Security\Token;

/**
 * An access token and the refresh token that renews it, issued together in
 * one family by {@see TokenServiceInterface::issuePair()} and
 * {@see TokenServiceInterface::rotate()}. Because they share the family,
 * detecting reuse of a refresh token revokes the access tokens issued with
 * it as well. Both plaintexts are shown to the client exactly once here.
 *
 * @since 1.0.0
 */
final readonly class TokenPair
{
    /**
     * @throws \InvalidArgumentException When the tokens are not an access and a refresh token of one family.
     */
    public function __construct(
        public IssuedToken $access,
        public IssuedToken $refresh,
    ) {
        if ($access->kind !== TokenKind::Access || $refresh->kind !== TokenKind::Refresh) {
            throw new \InvalidArgumentException('A token pair holds an access token and a refresh token.');
        }
        if ($access->family !== $refresh->family) {
            throw new \InvalidArgumentException('Both tokens of a pair must belong to the same family.');
        }
    }

    /** The family both tokens belong to, for {@see TokenServiceInterface::revokeFamily()}. */
    public function family(): string
    {
        return $this->refresh->family;
    }
}
