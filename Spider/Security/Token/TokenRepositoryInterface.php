<?php

declare(strict_types=1);

namespace Spider\Security\Token;

/** Storage boundary for token records, so {@see TokenService} never depends on a concrete database. */
interface TokenRepositoryInterface
{
    public function insert(TokenRecord $record): void;

    /** Looked up regardless of expiry/revocation state — callers decide what those mean. */
    public function findByHash(string $hash): ?TokenRecord;

    public function revokeById(string $id): void;

    /**
     * Revoke the token only if it is not revoked yet. Of several concurrent
     * calls for the same token, exactly one returns true.
     *
     * @return bool True when this call revoked the token.
     *
     * @since 1.0.0
     */
    public function revokeIfActive(string $id): bool;

    public function revokeByFamily(string $family): void;
}
