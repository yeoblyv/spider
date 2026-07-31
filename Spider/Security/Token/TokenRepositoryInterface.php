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

    public function revokeByFamily(string $family): void;
}
