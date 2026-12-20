<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

use Spider\Security\Token\TokenClaims;
use Spider\Security\Token\TokenKind;
use Spider\Security\Token\TokenServiceInterface;

/**
 * Shared resolve-from-request logic for guards that authenticate from a
 * presented opaque token rather than id/secret credentials.
 *
 * Only tokens of the kinds in $acceptedKinds authenticate, access tokens by
 * default. A refresh token is accepted only by
 * {@see TokenServiceInterface::rotate()}, never as a credential for a
 * request. logout() revokes the presented token.
 */
abstract class AbstractTokenGuard implements TokenGuardInterface
{
    private ?Identity $resolved = null;
    private ?TokenClaims $claims = null;
    private bool $attempted = false;

    /** @var list<TokenKind> */
    private readonly array $acceptedKinds;

    /**
     * @param list<TokenKind> $acceptedKinds Token kinds this guard authenticates.
     *
     * @since 1.0.0 The $acceptedKinds parameter.
     */
    public function __construct(
        protected readonly TokenServiceInterface $tokens,
        protected readonly CredentialStoreInterface $credentials,
        array $acceptedKinds = [TokenKind::Access],
    ) {
        if ($acceptedKinds === []) {
            throw new \InvalidArgumentException('A token guard must accept at least one token kind.');
        }
        $this->acceptedKinds = array_values($acceptedKinds);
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
        if ($claims === null || !in_array($claims->kind, $this->acceptedKinds, true)) {
            return null;
        }

        $identity = $this->credentials->findById($claims->subjectId);
        if ($identity === null) {
            return null;
        }
        $this->claims = $claims;

        return $this->resolved = $identity;
    }

    /** @since 1.0.0 */
    final public function claims(): ?TokenClaims
    {
        $this->user();

        return $this->claims;
    }

    /** Revokes the presented token, when one authenticated, and forgets the identity. */
    final public function logout(): void
    {
        $this->user();
        if ($this->claims !== null) {
            $this->tokens->revoke($this->claims->id);
        }
        $this->resolved = null;
        $this->claims = null;
        $this->attempted = true;
    }

    /** The presented token's plaintext, extracted from wherever this guard's transport puts it (a header, typically); null when absent. */
    abstract protected function extractToken(): ?string;
}
