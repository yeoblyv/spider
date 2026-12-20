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

    /**
     * Revokes every token of $subjectId that is not revoked yet.
     *
     * @return int The number of tokens this call revoked.
     *
     * @since 1.0.0
     */
    public function revokeBySubject(string $subjectId): int;

    /**
     * Every token of $subjectId, revoked and expired ones included, the
     * latest expiry first.
     *
     * @return list<TokenRecord>
     *
     * @since 1.0.0
     */
    public function findBySubject(string $subjectId): array;

    /**
     * Deletes every token of $subjectId, as part of erasing the subject's data.
     *
     * @return int The number of tokens deleted.
     *
     * @since 1.0.0
     */
    public function deleteBySubject(string $subjectId): int;

    /**
     * Deletes the tokens that expired, or were revoked, before $before.
     *
     * @return int The number of tokens deleted.
     *
     * @since 1.0.0
     */
    public function deleteExpired(\DateTimeImmutable $before): int;
}
