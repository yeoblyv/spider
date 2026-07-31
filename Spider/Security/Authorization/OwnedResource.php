<?php

declare(strict_types=1);

namespace Spider\Security\Authorization;

/** A resource that can report its own owner, for {@see OwnerPolicy}'s object-level anti-BOLA baseline check. */
interface OwnedResource
{
    public function ownerId(): int|string;
}
