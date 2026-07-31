<?php

declare(strict_types=1);

namespace Tests\Fixtures\Security\Authorization;

use Spider\Security\Authorization\OwnedResource;

final class FakePost implements OwnedResource
{
    public function __construct(private readonly int|string $ownerId)
    {
    }

    public function ownerId(): int|string
    {
        return $this->ownerId;
    }
}
