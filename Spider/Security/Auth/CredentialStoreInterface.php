<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

/**
 * The boundary between Guards and an application's own user storage. Spider
 * owns authentication mechanics, never the user table itself — an
 * application implements this once against its own model.
 */
interface CredentialStoreInterface
{
    /** Looked up by login identifier (e.g. email/username); null if none exists. Must not reveal via timing whether $id exists — see SessionGuard. */
    public function findByLoginId(string $id): ?Credential;

    /** Looked up by the identity's own primary id (e.g. from a resolved token's subject, or a stored session). */
    public function findById(int|string $id): ?Identity;

    /** Persists an upgraded password hash after a successful login whose stored hash used outdated cost parameters. */
    public function upgradeHash(Identity $identity, string $newHash): void;
}
