<?php

declare(strict_types=1);

namespace Spider\Security\Password;

/** argon2id password hashing with an application-wide pepper (docs/auth-toolkit-spec.md §3, §4). */
interface PasswordHasherInterface
{
    public function hash(#[\SensitiveParameter] string $plain): string;

    /** Constant-time comparison of $plain against $hash. */
    public function verify(#[\SensitiveParameter] string $plain, string $hash): bool;

    /** Whether $hash was produced with cost parameters older than the hasher's current ones and should be regenerated on next successful login. */
    public function needsRehash(string $hash): bool;

    /**
     * A well-formed hash, built without hashing anything, that matches no
     * password but costs as much to {@see verify()} as a real one made with
     * the current parameters. Login code verifies unknown accounts against
     * it, so response time does not reveal whether an account exists.
     *
     * @since 1.0.0
     */
    public function dummyHash(): string;
}
