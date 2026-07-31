<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

use Spider\Security\Token\TokenServiceInterface;

/** Shared resolve-from-request logic for guards that authenticate from a presented opaque token rather than id/secret credentials. */
abstract class AbstractTokenGuard implements GuardInterface
{
    private ?Identity $resolved = null;
    private bool $attempted = false;

    public function __construct(
        protected readonly TokenServiceInterface $tokens,
        protected readonly CredentialStoreInterface $credentials,
    ) {
    }

    final public function attempt(string $id, string $secret): Identity
    {
        throw new \BadMethodCallException(static::class . ' authenticates from a presented token, not id/secret credentials.');
    }

    final public function check(): bool
    {
        return $this->user() !== null;
    }

    final public function user(): ?Identity
    {
        if ($this->attempted) {
            return $this->resolved;
        }
        $this->attempted = true;

        $token = $this->extractToken();
        if ($token === null) {
            return null;
        }

        $claims = $this->tokens->resolve($token);
        if ($claims === null) {
            return null;
        }

        return $this->resolved = $this->credentials->findById($claims->subjectId);
    }

    final public function logout(): void
    {
        $this->resolved = null;
        $this->attempted = true;
    }

    /** The presented token's plaintext, extracted from wherever this guard's transport puts it (a header, typically); null when absent. */
    abstract protected function extractToken(): ?string;
}
