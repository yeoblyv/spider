<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Mfa;

use Spider\Security\Auth\Identity;

/**
 * Thrown when a user has provided a valid primary credential but requires a secondary
 * factor (MFA) to complete the authentication process.
 *
 * This allows guards to halt the login flow and return a specific response (e.g.,
 * redirecting to an MFA challenge page or returning a 401 with a specific challenge code)
 * instead of treating the login as a complete failure.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 * @since 1.0.0
 */
final class MfaRequiredException extends \RuntimeException
{
    /**
     * Constructs a new MfaRequiredException.
     *
     * @param Identity $identity The user who successfully passed the primary authentication factor.
     * @param string $message The exception message.
     * @param int $code The exception code.
     * @param \Throwable|null $previous The previous throwable used for the exception chaining.
     */
    public function __construct(
        private readonly Identity $identity,
        string $message = 'Multi-factor authentication required.',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Returns the identity that successfully passed the primary authentication factor.
     *
     * @return Identity
     */
    public function getIdentity(): Identity
    {
        return $this->identity;
    }
}
