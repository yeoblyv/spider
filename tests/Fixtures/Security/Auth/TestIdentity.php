<?php

declare(strict_types=1);

namespace Tests\Fixtures\Security\Auth;

use Spider\Security\Auth\Identity;

final class TestIdentity implements Identity
{
    public function __construct(private readonly int|string $id = 1)
    {
    }

    public function id(): int|string
    {
        return $this->id;
    }
}
