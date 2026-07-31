<?php

declare(strict_types=1);

namespace Tests\Fixtures\Security\Auth;

use Spider\Security\Auth\RoleAwareIdentity;

final class TestRoleAwareIdentity implements RoleAwareIdentity
{
    /** @param list<string> $roles */
    public function __construct(
        private readonly int|string $id = 1,
        private readonly array $roles = [],
    ) {
    }

    public function id(): int|string
    {
        return $this->id;
    }

    /** @return list<string> */
    public function roles(): array
    {
        return $this->roles;
    }
}
