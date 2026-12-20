<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

use Spider\Security\Token\TokenClaims;

/**
 * A guard that authenticates from a presented token and keeps that token's
 * claims, so later checks (scopes, token id) can read them.
 *
 * @since 1.0.0
 */
interface TokenGuardInterface extends GuardInterface
{
    /** The claims of the token that authenticated the current request, or null when none did. */
    public function claims(): ?TokenClaims;
}
