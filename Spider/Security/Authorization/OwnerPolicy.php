<?php

declare(strict_types=1);

namespace Spider\Security\Authorization;

use Spider\Security\Auth\Identity;

/**
 * Object-level anti-BOLA/IDOR baseline (docs/auth-toolkit-spec.md §6):
 * grants $actions only to the resource's own owner, read from the resource
 * instance itself — never inferred from a client-supplied id. Denies
 * outright for a function-level (class-string) resource, since there is no
 * instance to own yet.
 */
class OwnerPolicy implements PolicyInterface
{
    /** @param list<string> $actions Actions this policy grants to the owner; every other action is denied. */
    public function __construct(private readonly array $actions)
    {
    }

    /** A guest owns nothing, so null is always denied. */
    public function allows(?Identity $who, string $action, object|string $resource): bool
    {
        if ($who === null || !$resource instanceof OwnedResource || !in_array($action, $this->actions, true)) {
            return false;
        }

        return (string)$resource->ownerId() === (string)$who->id();
    }
}
