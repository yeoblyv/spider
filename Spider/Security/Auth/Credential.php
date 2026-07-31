<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

/** An identity paired with its stored password hash, as looked up by {@see CredentialStoreInterface::findByLoginId()}. */
final readonly class Credential
{
    public function __construct(
        public Identity $identity,
        public string $passwordHash,
    ) {
    }
}
