<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

/**
 * A pluggable authentication driver (docs/auth-toolkit-spec.md §4, §9). An
 * application selects a guard per pipeline (e.g. `session` for web,
 * `bearer`/`api-key` for an API).
 */
interface GuardInterface
{
    /**
     * Credential-based login (the `session` guard). A guard whose driver
     * authenticates from a presented token instead (bearer, api-key) has no
     * meaningful id/secret pair and throws \BadMethodCallException here.
     *
     * @throws AuthenticationException On invalid credentials or lockout. The message is
     *                                  identical for "unknown identifier" and "wrong secret",
     *                                  by design — see SessionGuard for why.
     */
    public function attempt(string $id, #[\SensitiveParameter] string $secret): Identity;

    public function check(): bool;

    public function user(): ?Identity;

    public function logout(): void;
}
