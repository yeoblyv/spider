<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Mfa;

/** A recovery code's one-time plaintext (show to the user now, never again) paired with the hash an application persists. */
final readonly class RecoveryCode
{
    public function __construct(
        public string $plaintext,
        public string $hash,
    ) {
    }
}
