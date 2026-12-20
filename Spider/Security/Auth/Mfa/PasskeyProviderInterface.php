<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Mfa;

use Spider\Security\Auth\Identity;

/**
 * Specialized provider for WebAuthn/Passkey registration and assertion.
 *
 * Prepares the framework for modern, phishing-resistant, passwordless authentication
 * flows, handling the generation of challenges and verification of cryptograms.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 * @since 1.0.0
 */
interface PasskeyProviderInterface extends MfaProviderInterface
{
    /**
     * Generates a cryptographic challenge for the client to sign.
     *
     * @param Identity $identity The user attempting authentication.
     * @return array<string, mixed> The challenge payload to be sent to the browser.
     */
    public function generateAssertionOptions(Identity $identity): array;

    /**
     * Verifies the cryptographic signature returned by the client authenticator.
     *
     * @param Identity $identity The user.
     * @param array<string, mixed> $clientResponse The raw response from the WebAuthn API.
     * @return bool True if the signature is valid and the challenge matches.
     */
    public function verifyAssertion(Identity $identity, array $clientResponse): bool;
}
