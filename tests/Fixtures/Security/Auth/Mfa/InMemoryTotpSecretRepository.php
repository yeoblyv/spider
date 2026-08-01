<?php

declare(strict_types=1);

namespace Tests\Fixtures\Security\Auth\Mfa;

use Spider\Security\Auth\Identity;
use Spider\Security\Auth\Mfa\TotpSecretRepositoryInterface;

/** An in-memory {@see TotpSecretRepositoryInterface}, per docs/testing.md §4. */
final class InMemoryTotpSecretRepository implements TotpSecretRepositoryInterface
{
    /** @var array<int|string, string> */
    private array $secrets = [];

    public function enroll(Identity $identity, string $secret): void
    {
        $this->secrets[$identity->id()] = $secret;
    }

    public function secretFor(Identity $identity): ?string
    {
        return $this->secrets[$identity->id()] ?? null;
    }
}
