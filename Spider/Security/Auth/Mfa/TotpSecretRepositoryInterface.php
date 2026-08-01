<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Mfa;

use Spider\Security\Auth\Identity;

/**
 * The storage boundary between {@see TotpProvider} and an application's own
 * user model — a TOTP secret is a per-user attribute, the same boundary
 * {@see \Spider\Security\Auth\CredentialStoreInterface} draws for passwords,
 * implemented once per application rather than shipped as a generic default.
 */
interface TotpSecretRepositoryInterface
{
    /** The base32-encoded TOTP secret enrolled for $identity, or null if not enrolled. */
    public function secretFor(Identity $identity): ?string;
}
