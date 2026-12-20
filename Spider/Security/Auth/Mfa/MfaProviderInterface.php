<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Mfa;

use Spider\Security\Auth\Identity;

/**
 * A provider for verifying a secondary authentication factor (MFA).
 *
 * Supports various MFA mechanisms like TOTP (Time-based One-Time Password)
 * or backup codes. Modern passwordless flows (WebAuthn) may use specialized
 * interfaces like PasskeyProviderInterface instead.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 * @since 1.0.0
 */
interface MfaProviderInterface
{
    /**
     * Verifies a multi-factor authentication token against a user's enrolled factor.
     *
     * @param Identity $identity The user attempting authentication.
     * @param string $token The code or token provided by the user.
     * @return bool True if the token is valid for the given identity.
     */
    public function verify(Identity $identity, string $token): bool;

    /**
     * Determines if the user has enrolled in this MFA factor.
     *
     * @param Identity $identity The user.
     * @return bool True if enrolled.
     */
    public function isEnrolled(Identity $identity): bool;
}
